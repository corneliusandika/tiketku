<?php

namespace App\Services;

/**
 * Pengiriman email: e-ticket setelah pembayaran lunas dan tautan reset password.
 *
 * SMTP diatur lewat .env (email.protocol, email.SMTPHost, dst). Jika belum diatur,
 * email tidak dikirim dan isinya dicatat ke log supaya alur aplikasi tetap berjalan.
 */
class NotificationService
{
    public function isConfigured(): bool
    {
        $config = config('Email');

        return $config->protocol === 'smtp' && trim($config->SMTPHost) !== '';
    }

    /**
     * Mengirim seluruh e-ticket sebuah booking ke email pemesan, satu PDF per tiket.
     */
    public function sendTickets(int $bookingId): bool
    {
        $booking = db_connect()->table('bookings')
            ->select('bookings.booking_code, users.name, users.email, events.event_name, events.event_date, events.start_time, events.venue')
            ->join('users', 'users.id = bookings.user_id')
            ->join('events', 'events.id = bookings.event_id')
            ->where('bookings.id', $bookingId)
            ->get()->getRowArray();

        if ($booking === null) {
            return false;
        }

        $tickets = (new TicketService())->forBooking($bookingId);

        if ($tickets === []) {
            return false;
        }

        $subject = 'E-Ticket ' . $booking['event_name'] . ' (' . $booking['booking_code'] . ')';
        $body    = view('emails/tickets', ['booking' => $booking, 'tickets' => $tickets]);

        if (! $this->isConfigured()) {
            log_message('info', 'Email e-ticket {code} untuk {email} tidak dikirim karena SMTP belum diatur.', [
                'code'  => $booking['booking_code'],
                'email' => $booking['email'],
            ]);

            return false;
        }

        $email   = $this->mailer();
        $qr      = new QRCodeService();
        $export  = new ExportService();

        $email->setTo($booking['email']);
        $email->setSubject($subject);
        $email->setMessage($body);

        foreach ($tickets as $ticket) {
            $pdf = $export->renderPdf('tickets/pdf', [
                'ticket' => $ticket,
                'qr'     => $qr->dataUri($ticket['qr_token'], 400),
            ]);

            $email->attach($pdf, 'attachment', 'e-ticket-' . $ticket['ticket_code'] . '.pdf', 'application/pdf');
        }

        return $this->deliver($email, 'e-ticket ' . $booking['booking_code']);
    }

    public function sendPasswordReset(string $to, string $name, string $link): bool
    {
        if (! $this->isConfigured()) {
            log_message('info', 'Tautan reset password untuk {email}: {link}', ['email' => $to, 'link' => $link]);

            return false;
        }

        $email = $this->mailer();
        $email->setTo($to);
        $email->setSubject('Reset password akun TIKETIN');
        $email->setMessage(view('emails/reset_password', ['name' => $name, 'link' => $link]));

        return $this->deliver($email, 'reset password ' . $to);
    }

    protected function mailer(): \CodeIgniter\Email\Email
    {
        $config = config('Email');
        $email  = service('email', null, false);

        $email->setMailType('html');
        $email->setFrom(
            $config->fromEmail !== '' ? $config->fromEmail : tiketin_config()->supportEmail,
            $config->fromName !== '' ? $config->fromName : tiketin_config()->appName
        );

        return $email;
    }

    protected function deliver(\CodeIgniter\Email\Email $email, string $context): bool
    {
        try {
            if ($email->send(false)) {
                return true;
            }

            log_message('error', 'Gagal mengirim email ' . $context . ': ' . strip_tags($email->printDebugger(['headers'])));
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengirim email ' . $context . ': ' . $e->getMessage());
        }

        return false;
    }
}
