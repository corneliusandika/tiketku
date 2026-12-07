<?php

namespace App\Controllers;

use App\Models\EventOfficerModel;
use App\Models\EventModel;
use App\Services\CheckInService;

class ValidationController extends BaseController
{
    public function index()
    {
        $user    = current_user();
        $events  = $this->availableEvents();

        return $this->render('officer/scan', [
            'title'  => 'Validasi Tiket',
            'events' => $events,
        ]);
    }

    public function validateTicket()
    {
        $user    = current_user();
        $token   = (string) $this->request->getPost('token');
        $eventId = (int) $this->request->getPost('event_id');

        if ($eventId > 0 && ! $this->canScanEvent($eventId)) {
            return $this->jsonError('Anda tidak ditugaskan pada acara tersebut.', 403);
        }

        $allowedEventIds = $this->allowedEventIds();

        $result = (new CheckInService())->validate(
            $token,
            (int) $user['id'],
            $eventId > 0 ? $eventId : null,
            $allowedEventIds
        );

        $ticket = $result['ticket'];

        return $this->response->setJSON([
            'success' => $result['status'] === 'success',
            'status'  => $result['status'],
            'message' => $result['message'],
            'ticket'  => $ticket === null ? null : [
                'ticket_code'   => $ticket['ticket_code'],
                'attendee_name' => $ticket['attendee_name'],
                'event_name'    => $ticket['event_name'],
                'ticket_name'   => $ticket['ticket_name'],
                'event_date'    => tanggal_id($ticket['event_date']),
                'venue'         => $ticket['venue'],
                'status'        => $ticket['status'],
            ],
            'csrf'    => csrf_hash(),
        ]);
    }

    public function history(?int $eventId = null)
    {
        $events  = $this->availableEvents();
        $queryId = (int) $this->request->getGet('event');

        if ($eventId === null && $queryId > 0) {
            $eventId = $queryId;
        }

        if ($eventId !== null && ! $this->canScanEvent($eventId)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        $history = (new CheckInService())->history($eventId, $this->allowedEventIds());

        return $this->render('officer/history', [
            'title'   => 'Riwayat Check-in',
            'events'  => $events,
            'eventId' => $eventId,
            'history' => $history,
        ]);
    }

    protected function availableEvents(): array
    {
        $user = current_user();

        if ($user['role_name'] === 'officer') {
            return (new EventOfficerModel())->eventsForOfficer((int) $user['id']);
        }

        $builder = (new EventModel())->baseQuery()
            ->whereIn('events.status', ['published', 'draft'])
            ->orderBy('events.event_date', 'DESC');

        if ($user['role_name'] === 'organizer') {
            $builder->where('events.organizer_id', $user['id']);
        }

        return $builder->get()->getResultArray();
    }

    protected function canScanEvent(int $eventId): bool
    {
        $allowed = $this->allowedEventIds();

        return $allowed === null || in_array($eventId, $allowed, true);
    }

    /**
     * Daftar event yang boleh divalidasi. null berarti seluruh acara (admin).
     *
     * @return array<int, int>|null
     */
    protected function allowedEventIds(): ?array
    {
        $user = current_user();

        return match ($user['role_name']) {
            'admin'     => null,
            'organizer' => array_map(static fn ($row) => (int) $row['id'], $this->availableEvents()),
            'officer'   => array_map(static fn ($row) => (int) $row['id'], $this->availableEvents()),
            default     => [],
        };
    }
}
