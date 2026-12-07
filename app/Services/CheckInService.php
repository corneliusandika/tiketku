<?php

namespace App\Services;

use App\Models\ActivityLogModel;
use App\Models\CheckInModel;
use App\Models\ETicketModel;
use App\Models\EventOfficerModel;
use App\Models\UserModel;

class CheckInService
{
    protected ETicketModel $tickets;
    protected CheckInModel $checkIns;
    protected EventOfficerModel $officers;

    public function __construct()
    {
        $this->tickets  = new ETicketModel();
        $this->checkIns = new CheckInModel();
        $this->officers = new EventOfficerModel();
    }

    /**
     * Memvalidasi token QR dan mencatat check-in secara atomik.
     *
     * Urutan pemeriksaan: token dikenal -> petugas berwenang -> acara sesuai pilihan ->
     * booking lunas -> tiket belum dibatalkan/dipakai. Baris tiket dikunci (FOR UPDATE)
     * sehingga dua petugas yang memindai bersamaan tidak bisa sama-sama berhasil.
     *
     * @param array<int, int>|null $allowedEventIds null berarti semua acara (admin)
     *
     * @return array{status: string, message: string, ticket: ?array}
     */
    public function validate(string $token, int $officerId, ?int $eventId = null, ?array $allowedEventIds = null): array
    {
        $token = trim($token);

        if ($token === '' || ! preg_match('/^[a-f0-9]{16,64}$/i', $token)) {
            return ['status' => 'invalid', 'message' => 'QR Code tidak dikenali sebagai tiket TIKETIN.', 'ticket' => null];
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $ticket = $db->DBDriver === 'MySQLi'
                ? $db->query('SELECT * FROM e_tickets WHERE qr_token = ? FOR UPDATE', [$token])->getRowArray()
                : $db->table('e_tickets')->where('qr_token', $token)->get()->getRowArray();

            if ($ticket === null) {
                $db->transRollback();

                return ['status' => 'invalid', 'message' => 'Tiket tidak dikenali. QR Code tidak valid.', 'ticket' => null];
            }

            $detail = $this->tickets->findByCode($ticket['ticket_code']);

            if ($detail === null) {
                $db->transRollback();

                return ['status' => 'invalid', 'message' => 'Data tiket tidak lengkap.', 'ticket' => null];
            }

            if ($allowedEventIds !== null && ! in_array((int) $detail['event_id'], array_map('intval', $allowedEventIds), true)) {
                // Data peserta tidak ditampilkan ke petugas yang tidak ditugaskan.
                return $this->reject($db, $ticket, $officerId, 'forbidden', 'Anda tidak ditugaskan pada acara tiket ini.', null);
            }

            if ($eventId !== null && (int) $detail['event_id'] !== $eventId) {
                return $this->reject($db, $ticket, $officerId, 'wrong_event', 'Tiket ini untuk acara "' . $detail['event_name'] . '", bukan acara yang sedang divalidasi.', $detail);
            }

            if ($detail['booking_status'] !== 'paid') {
                return $this->reject($db, $ticket, $officerId, 'unpaid', 'Tiket ini belum lunas atau booking-nya tidak aktif.', $detail);
            }

            if ($ticket['status'] === 'cancelled') {
                return $this->reject($db, $ticket, $officerId, 'cancelled', 'Tiket ini telah dibatalkan.', $detail);
            }

            if ($ticket['status'] === 'used') {
                $last = $db->table('check_ins')
                    ->where('e_ticket_id', $ticket['id'])
                    ->where('status', 'success')
                    ->orderBy('checkin_time', 'DESC')
                    ->get()->getRowArray();

                return $this->reject($db, $ticket, $officerId, 'used', 'Tiket sudah digunakan pada ' . tanggal_waktu_id($last['checkin_time'] ?? null) . ' WIB.', $detail);
            }

            $db->table('e_tickets')
                ->where('id', $ticket['id'])
                ->where('status', 'valid')
                ->update([
                    'status'     => 'used',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            if ($db->affectedRows() < 1) {
                $db->transRollback();

                return ['status' => 'used', 'message' => 'Tiket sudah digunakan oleh petugas lain.', 'ticket' => $detail];
            }

            $this->checkIns->insert([
                'e_ticket_id'  => $ticket['id'],
                'officer_id'   => $officerId,
                'checkin_time' => date('Y-m-d H:i:s'),
                'status'       => 'success',
                'note'         => 'Check-in berhasil',
            ]);

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            throw $e;
        }

        (new ActivityLogModel())->record('checkin.success', 'Check-in tiket ' . $ticket['ticket_code'] . ' (' . $detail['event_name'] . ')', $officerId);

        $detail['status'] = 'used';

        return ['status' => 'success', 'message' => 'Check-in berhasil. Selamat menikmati acara!', 'ticket' => $detail];
    }

    /**
     * Mencatat percobaan check-in yang ditolak lalu menutup transaksi.
     */
    protected function reject($db, array $ticket, int $officerId, string $status, string $message, ?array $detail): array
    {
        $this->checkIns->insert([
            'e_ticket_id'  => $ticket['id'],
            'officer_id'   => $officerId,
            'checkin_time' => date('Y-m-d H:i:s'),
            'status'       => 'rejected',
            'note'         => mb_substr($message, 0, 255),
        ]);

        $db->transCommit();

        (new ActivityLogModel())->record('checkin.rejected', 'Tiket ' . $ticket['ticket_code'] . ': ' . $message, $officerId);

        return ['status' => $status, 'message' => $message, 'ticket' => $detail];
    }

    /**
     * @param array<int, int>|null $eventIds null berarti seluruh acara
     */
    public function history(?int $eventId = null, ?array $eventIds = null): array
    {
        $db = db_connect();

        $builder = $db->table('check_ins')
            ->select('check_ins.*, e_tickets.ticket_code, e_tickets.attendee_name, users.name AS officer_name, events.event_name, events.id AS event_id')
            ->join('e_tickets', 'e_tickets.id = check_ins.e_ticket_id', 'left')
            ->join('booking_items', 'booking_items.id = e_tickets.booking_item_id', 'left')
            ->join('bookings', 'bookings.id = booking_items.booking_id', 'left')
            ->join('events', 'events.id = bookings.event_id', 'left')
            ->join('users', 'users.id = check_ins.officer_id', 'left')
            ->orderBy('check_ins.checkin_time', 'DESC');

        if ($eventId !== null) {
            $builder->where('bookings.event_id', $eventId);
        } elseif ($eventIds !== null) {
            $builder->whereIn('bookings.event_id', $eventIds === [] ? [-1] : $eventIds);
        }

        return $builder->get()->getResultArray();
    }

    public function officers(): array
    {
        return (new UserModel())
            ->select('users.id, users.name, users.email, roles.role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('roles.role_name', 'officer')
            ->where('users.deleted_at', null)
            ->orderBy('users.name')
            ->findAll();
    }
}
