<?php

namespace App\Models;

use CodeIgniter\Model;

class TicketCategoryModel extends Model
{
    protected $table         = 'ticket_categories';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'event_id', 'ticket_name', 'price', 'quota', 'reserved_qty', 'sold_qty',
        'max_per_order', 'sale_start', 'sale_end', 'status',
    ];
    protected $useTimestamps = true;
    protected $useSoftDeletes = true;

    public function forEvent(int $eventId)
    {
        return $this->where('event_id', $eventId)
            ->where('deleted_at', null)
            ->orderBy('price', 'ASC');
    }

    public function isOnSale(array $ticket): bool
    {
        $now = date('Y-m-d H:i:s');

        if ($ticket['status'] !== 'active') {
            return false;
        }

        if (! empty($ticket['sale_start']) && $now < $ticket['sale_start']) {
            return false;
        }

        if (! empty($ticket['sale_end']) && $now > $ticket['sale_end']) {
            return false;
        }

        return available_stock($ticket) > 0;
    }
}
