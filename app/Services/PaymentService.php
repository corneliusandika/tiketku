<?php

namespace App\Services;

use App\Models\ActivityLogModel;
use App\Models\BookingModel;
use App\Models\PaymentLogModel;
use App\Models\PaymentModel;

class PaymentService
{
    public const RESULT_PAID      = 'paid';
    public const RESULT_DUPLICATE = 'duplicate';
    public const RESULT_LATE      = 'late';

    protected PaymentModel $payments;
    protected BookingModel $bookings;
    protected PaymentLogModel $logs;
    protected TicketService $ticketService;

    public function __construct()
    {
        $this->payments      = new PaymentModel();
        $this->bookings      = new BookingModel();
        $this->logs          = new PaymentLogModel();
        $this->ticketService = new TicketService();
    }

    /**
     * Membuat tagihan pembayaran untuk booking yang masih pending.
     * Satu booking boleh punya beberapa percobaan; tagihan lama dengan metode lain ditutup.
     *
     * @throws \RuntimeException
     */
    public function createForBooking(array $booking, string $method): array
    {
        if (! array_key_exists($method, tiketin_config()->activePaymentMethods())) {
            throw new \RuntimeException('Metode pembayaran tidak tersedia.');
        }

        $booking = (new BookingService())->expireIfOverdue($booking);

        if ($booking['status'] === 'expired') {
            throw new \RuntimeException('Batas waktu pembayaran sudah lewat. Booking dibatalkan dan stok dilepas.');
        }

        if ($booking['status'] !== 'pending') {
            throw new \RuntimeException('Booking ini tidak dapat dibayar.');
        }

        $existing = $this->payments
            ->where('booking_id', $booking['id'])
            ->where('payment_status', 'pending')
            ->orderBy('id', 'DESC')
            ->first();

        if ($existing !== null && $existing['payment_method'] === $method) {
            return $existing;
        }

        if ($existing !== null) {
            $this->payments->update($existing['id'], ['payment_status' => 'failed']);
        }

        $id = $this->payments->insert([
            'booking_id'        => $booking['id'],
            'payment_reference' => $this->payments->generateReference(),
            'payment_method'    => $method,
            'amount'            => $booking['total_amount'],
            'payment_status'    => 'pending',
        ], true);

        $payment = $this->payments->find($id);

        (new ActivityLogModel())->record('payment.create', 'Tagihan ' . $payment['payment_reference'] . ' (' . payment_method_label($method) . ') untuk booking ' . $booking['booking_code'], (int) $booking['user_id']);

        return $payment;
    }

    /**
     * Memproses callback payment gateway.
     *
     * Urutan: verifikasi signature -> simpan log -> cocokkan referensi dan nominal ->
     * ubah status. Idempotent: callback berulang tidak menerbitkan tiket ganda.
     *
     * @return array{status: string, message: string}
     */
    public function handleCallback(array $payload, string $signature): array
    {
        $reference = (string) ($payload['reference'] ?? '');
        $status    = (string) ($payload['status'] ?? '');
        $amount    = $payload['amount'] ?? null;

        $validSignature = $signature !== '' && hash_equals(self::sign($payload), $signature);

        $logId = $this->logs->insert([
            'payment_id'       => null,
            'gateway_event_id' => mb_substr((string) ($payload['event_id'] ?? ''), 0, 120),
            'payload'          => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'signature_valid'  => $validSignature ? 1 : 0,
            'processed_at'     => date('Y-m-d H:i:s'),
        ], true);

        if (! $validSignature) {
            return ['status' => 'rejected', 'message' => 'Signature tidak valid.'];
        }

        if ($reference === '' || $status === '' || $amount === null || ! is_numeric($amount)) {
            return ['status' => 'rejected', 'message' => 'Payload tidak lengkap.'];
        }

        $payment = $this->payments->findByReference($reference);

        if ($payment === null) {
            return ['status' => 'ignored', 'message' => 'Referensi pembayaran tidak ditemukan.'];
        }

        $this->logs->update($logId, ['payment_id' => $payment['id']]);

        if (abs((float) $amount - (float) $payment['amount']) > 0.009) {
            return ['status' => 'rejected', 'message' => 'Nominal pembayaran tidak sesuai.'];
        }

        if (in_array($payment['payment_status'], ['paid', 'refunded'], true)) {
            return ['status' => 'duplicate', 'message' => 'Callback sudah pernah diproses.'];
        }

        $booking = $this->bookings->find($payment['booking_id']);

        if ($booking === null) {
            return ['status' => 'ignored', 'message' => 'Booking tidak ditemukan.'];
        }

        if ($status === 'paid') {
            $result = $this->markPaid($payment, $booking);

            return match ($result) {
                self::RESULT_PAID      => ['status' => 'ok', 'message' => 'Pembayaran terverifikasi, e-ticket diterbitkan.'],
                self::RESULT_DUPLICATE => ['status' => 'duplicate', 'message' => 'Callback sudah pernah diproses.'],
                default                => ['status' => 'late', 'message' => 'Booking sudah tidak aktif. Pembayaran dicatat untuk refund manual.'],
            };
        }

        if (in_array($status, ['failed', 'expired'], true)) {
            if ($payment['payment_status'] === 'pending') {
                $this->payments->update($payment['id'], ['payment_status' => $status]);
            }

            return ['status' => 'ok', 'message' => 'Pembayaran ditandai ' . $status . '.'];
        }

        return ['status' => 'ignored', 'message' => 'Status tidak dikenali.'];
    }

    /**
     * Signature = HMAC-SHA256("reference|status|amount", webhookSecret).
     */
    public static function sign(array $payload): string
    {
        $raw = ($payload['reference'] ?? '') . '|' . ($payload['status'] ?? '') . '|' . ($payload['amount'] ?? '');

        return hash_hmac('sha256', $raw, tiketin_config()->webhookSecret);
    }

    /**
     * Menyelesaikan pembayaran secara atomik: booking dikunci, stok reserved -> sold,
     * booking dan payment menjadi paid, lalu e-ticket diterbitkan dalam transaksi yang sama.
     *
     * @return string paid|duplicate|late
     */
    public function markPaid(array $payment, array $booking): string
    {
        $db = db_connect();
        $db->transBegin();

        try {
            $fresh = BookingService::lockBooking((int) $booking['id']);
            $now   = date('Y-m-d H:i:s');

            $currentPayment = $db->table('payments')->where('id', $payment['id'])->get()->getRowArray();

            if ($currentPayment !== null && $currentPayment['payment_status'] === 'paid') {
                $db->transCommit();

                return self::RESULT_DUPLICATE;
            }

            if ($fresh === null || $fresh['status'] !== 'pending') {
                // Booking sudah expired, dibatalkan, atau sudah dilunasi pembayaran lain.
                // Stok tidak disentuh; pembayaran ditandai untuk ditindaklanjuti (refund manual).
                $db->table('payments')->where('id', $payment['id'])->update([
                    'payment_status' => 'failed',
                    'updated_at'     => $now,
                ]);
                $db->transCommit();

                (new ActivityLogModel())->record(
                    'payment.late',
                    'Pembayaran ' . $payment['payment_reference'] . ' diterima saat booking berstatus ' . ($fresh['status'] ?? 'tidak ada') . '. Perlu refund manual.',
                    $fresh !== null ? (int) $fresh['user_id'] : null
                );

                return self::RESULT_LATE;
            }

            $items = $db->table('booking_items')->where('booking_id', $booking['id'])->orderBy('ticket_category_id')->get()->getResultArray();

            foreach ($items as $item) {
                $db->table('ticket_categories')
                    ->where('id', $item['ticket_category_id'])
                    ->set('reserved_qty', 'GREATEST(reserved_qty - ' . (int) $item['quantity'] . ', 0)', false)
                    ->set('sold_qty', 'sold_qty + ' . (int) $item['quantity'], false)
                    ->update();
            }

            $db->table('bookings')->where('id', $booking['id'])->update([
                'status'     => 'paid',
                'paid_at'    => $now,
                'updated_at' => $now,
            ]);

            $db->table('payments')->where('id', $payment['id'])->update([
                'payment_status' => 'paid',
                'paid_at'        => $now,
                'updated_at'     => $now,
            ]);

            // Percobaan lain yang masih menunggu ditutup: hanya satu pembayaran sukses per booking.
            $db->table('payments')
                ->where('booking_id', $booking['id'])
                ->where('id !=', $payment['id'])
                ->where('payment_status', 'pending')
                ->update(['payment_status' => 'failed', 'updated_at' => $now]);

            $this->ticketService->issueForBooking((int) $booking['id']);

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        (new ActivityLogModel())->record('payment.paid', 'Pembayaran ' . $payment['payment_reference'] . ' lunas', (int) $booking['user_id']);

        // Email di luar transaksi: kegagalan SMTP tidak boleh membatalkan pembayaran.
        (new NotificationService())->sendTickets((int) $booking['id']);

        return self::RESULT_PAID;
    }

    /**
     * Simulasi callback "paid" dari payment gateway untuk lingkungan pengembangan.
     * Melewati jalur webhook yang sama (signature, nominal, idempotency).
     */
    public function simulateSuccess(array $payment): array
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException('Simulasi pembayaran tidak tersedia.');
        }

        $payload = [
            'reference' => $payment['payment_reference'],
            'status'    => 'paid',
            'amount'    => number_format((float) $payment['amount'], 2, '.', ''),
            'event_id'  => 'SIM-' . strtoupper(bin2hex(random_bytes(4))),
        ];

        return $this->handleCallback($payload, self::sign($payload));
    }

    public function forBooking(int $bookingId): array
    {
        return $this->payments->where('booking_id', $bookingId)->orderBy('id', 'DESC')->findAll();
    }
}
