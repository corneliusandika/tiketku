<?php

namespace App\Models;

use CodeIgniter\Model;

class EventModel extends Model
{
    protected $table         = 'events';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'organizer_id', 'category_id', 'event_name', 'slug', 'description', 'poster',
        'event_date', 'start_time', 'end_time', 'venue', 'address', 'status',
    ];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;

    public function baseQuery()
    {
        return $this->db->table('events')
            ->select('events.*, event_categories.category_name, users.name AS organizer_name')
            ->join('event_categories', 'event_categories.id = events.category_id', 'left')
            ->join('users', 'users.id = events.organizer_id', 'left')
            ->where('events.deleted_at', null);
    }

    public function findWithRelations(int $id): ?array
    {
        return $this->baseQuery()->where('events.id', $id)->get()->getRowArray();
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->baseQuery()->where('events.slug', $slug)->get()->getRowArray();
    }

    public function published()
    {
        return $this->baseQuery()
            ->where('events.status', 'published')
            ->where('events.event_date >=', date('Y-m-d'));
    }

    public function forOrganizer(int $organizerId)
    {
        return $this->baseQuery()->where('events.organizer_id', $organizerId);
    }

    public function ownedBy(int $eventId, int $userId): bool
    {
        return $this->where('id', $eventId)->where('organizer_id', $userId)->countAllResults() > 0;
    }
}
