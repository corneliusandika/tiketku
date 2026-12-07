<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\ETicketModel;
use App\Services\NotificationService;
use App\Services\ExportService;
use App\Services\QRCodeService;
use App\Services\TicketService;

class ETicketController extends BaseController
{
    public function index()
    {
        $user    = current_user();
        $tickets = (new ETicketModel())->forUser((int) $user['id']);

        return $this->render('tickets/index', [
            'title'   => 'Tiket Saya',
            'tickets' => $tickets,
        ]);
    }

    public function show(string $code)
    {
        $user   = current_user();
        $ticket = (new TicketService())->findForUser($code, (int) $user['id']);

        if ($ticket === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Tiket tidak ditemukan.');
        }

        $qr = (new QRCodeService())->dataUri($ticket['qr_token']);

        return $this->render('tickets/show', [
            'title'  => 'E-Ticket',
            'ticket'       => $ticket,
            'qr'           => $qr,
            'emailEnabled' => (new NotificationService())->isConfigured(),
        ]);
    }

    /**
     * Mengirim ulang seluruh e-ticket dalam booking ke email pemesan (FR-050).
     */
    public function email(string $code)
    {
        $user   = current_user();
        $ticket = (new TicketService())->findForUser($code, (int) $user['id']);

        if ($ticket === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Tiket tidak ditemukan.');
        }

        $notifier = new NotificationService();

        if (! $notifier->isConfigured()) {
            return redirect()->back()->with('error', 'Pengiriman email belum diaktifkan oleh pengelola. Silakan unduh e-ticket dalam format PDF.');
        }

        $cacheKey = 'ticket_email_' . (int) $ticket['booking_id'];

        if (cache($cacheKey)) {
            return redirect()->back()->with('error', 'E-ticket baru saja dikirim. Coba lagi beberapa menit lagi.');
        }

        if (! $notifier->sendTickets((int) $ticket['booking_id'])) {
            return redirect()->back()->with('error', 'Email gagal dikirim. Silakan coba lagi nanti atau unduh PDF.');
        }

        cache()->save($cacheKey, 1, 120);
        (new ActivityLogModel())->record('ticket.email', 'E-ticket booking ' . $ticket['booking_code'] . ' dikirim ke ' . $user['email']);

        return redirect()->back()->with('success', 'E-ticket sudah dikirim ke ' . $user['email'] . '.');
    }

    public function pdf(string $code)
    {
        $user   = current_user();
        $ticket = (new TicketService())->findForUser($code, (int) $user['id']);

        if ($ticket === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Tiket tidak ditemukan.');
        }

        $qr = (new QRCodeService())->dataUri($ticket['qr_token'], 400);

        return (new ExportService())->pdf('tickets/pdf', [
            'ticket' => $ticket,
            'qr'     => $qr,
        ], 'e-ticket-' . $ticket['ticket_code']);
    }
}
