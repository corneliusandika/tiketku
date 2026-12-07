<?php

namespace App\Controllers;

use App\Models\BookingModel;
use App\Services\BookingService;
use App\Services\PaymentService;

class PaymentController extends BaseController
{
    public function store()
    {
        $user    = current_user();
        $code    = (string) $this->request->getPost('booking_code');
        $method  = (string) $this->request->getPost('payment_method');
        $booking = (new BookingModel())->where('booking_code', $code)->where('user_id', $user['id'])->first();

        if ($booking === null) {
            return redirect()->back()->with('error', 'Booking tidak ditemukan.');
        }

        try {
            $payment = (new PaymentService())->createForBooking($booking, $method);
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->to('/customer/payments/' . $payment['payment_reference'])
            ->with('success', 'Instruksi pembayaran dibuat. Selesaikan sebelum batas waktu.');
    }

    public function show(string $reference)
    {
        $user    = current_user();
        $payment = (new \App\Models\PaymentModel())->findByReference($reference);

        if ($payment === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pembayaran tidak ditemukan.');
        }

        $bookingRow = (new BookingModel())->find($payment['booking_id']);

        if ($bookingRow === null || (int) $bookingRow['user_id'] !== (int) $user['id']) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Pembayaran tidak ditemukan.');
        }

        if ($bookingRow['status'] === 'pending' && strtotime((string) $bookingRow['expired_at']) < time()) {
            (new BookingService())->expireIfOverdue($bookingRow);
            $bookingRow = (new BookingModel())->find($payment['booking_id']);
            $payment    = (new \App\Models\PaymentModel())->find($payment['id']);
        }

        $event = (new \App\Models\EventModel())->find($bookingRow['event_id']);

        return $this->render('payments/show', [
            'title'        => 'Pembayaran',
            'payment'      => $payment,
            'booking'      => $bookingRow,
            'event'        => $event,
            'isSimulation' => ENVIRONMENT !== 'production',
        ]);
    }

    public function simulate(string $reference)
    {
        if (ENVIRONMENT === 'production') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $user    = current_user();
        $payment = (new \App\Models\PaymentModel())->findByReference($reference);
        $booking = $payment === null ? null : (new BookingModel())->find($payment['booking_id']);

        if ($payment === null || $booking === null || (int) $booking['user_id'] !== (int) $user['id']) {
            return redirect()->back()->with('error', 'Pembayaran tidak ditemukan.');
        }

        $result = (new PaymentService())->simulateSuccess($payment);

        if (! in_array($result['status'], ['ok', 'duplicate'], true)) {
            return redirect()->to('/customer/bookings/' . $booking['booking_code'])->with('error', $result['message']);
        }

        return redirect()->to('/customer/bookings/' . $booking['booking_code'])
            ->with('success', 'Pembayaran berhasil diverifikasi. E-ticket Anda sudah terbit.');
    }

    /**
     * Webhook payment gateway. Tanpa sesi login, wajib signature valid.
     */
    public function webhook()
    {
        $signature = (string) $this->request->getHeaderLine('X-Payment-Signature');
        $payload   = $this->request->getJSON(true) ?? $this->request->getPost();

        if (! is_array($payload)) {
            return $this->jsonError('Payload tidak valid.', 400);
        }

        $result = (new PaymentService())->handleCallback($payload, $signature);

        $code = match ($result['status']) {
            'ok', 'duplicate', 'late' => 200,
            'rejected'        => 401,
            default           => 202,
        };

        return $this->response->setStatusCode($code)->setJSON($result);
    }
}
