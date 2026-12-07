<?php

namespace App\Models;

use CodeIgniter\Model;

class EventOfficerModel extends Model
{
    protected $table         = 'event_officers';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['event_id', 'officer_id', 'assigned_at'];
    protected $useTimestamps = true;

    public function eventsForOfficer(int $officerId): array
    {
        return $this->db->table('event_officers')
            ->select('events.*, event_categories.category_name')
            ->join('events', 'events.id = event_officers.event_id', 'left')
            ->join('event_categories', 'event_categories.id = events.category_id', 'left')
            ->where('event_officers.officer_id', $officerId)
            ->where('events.deleted_at', null)
            ->orderBy('events.event_date', 'DESC')
            ->get()->getResultArray();
    }

    public function officersForEvent(int $eventId): array
    {
        return $this->db->table('event_officers')
            ->select('users.id, users.name, users.email, event_officers.assigned_at')
            ->join('users', 'users.id = event_officers.officer_id', 'left')
            ->where('event_officers.event_id', $eventId)
            ->get()->getResultArray();
    }

    public function isAssigned(int $eventId, int $officerId): bool
    {
        return $this->where('event_id', $eventId)->where('officer_id', $officerId)->countAllResults() > 0;
    }
}
