<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;

class EventController extends BaseController
{
    public function index()
    {
        $events   = new EventModel();
        $tickets  = new TicketCategoryModel();
        $search   = trim((string) $this->request->getGet('q'));
        $category = (int) $this->request->getGet('category');
        $sort     = (string) ($this->request->getGet('sort') ?? 'date');

        $events->select('events.*, event_categories.category_name, users.name AS organizer_name')
            ->join('event_categories', 'event_categories.id = events.category_id', 'left')
            ->join('users', 'users.id = events.organizer_id', 'left')
            ->where('events.deleted_at', null)
            ->where('events.status', 'published')
            ->where('events.event_date >=', date('Y-m-d'));

        if ($search !== '') {
            $events->groupStart()
                ->like('events.event_name', $search)
                ->orLike('events.venue', $search)
                ->orLike('events.address', $search)
                ->groupEnd();
        }

        if ($category > 0) {
            $events->where('events.category_id', $category);
        }

        $events->orderBy('events.event_date', $sort === 'newest' ? 'DESC' : 'ASC');

        $list  = $events->paginate(9);
        $pager = $events->pager;

        foreach ($list as &$event) {
            $event['tickets']   = $tickets->forEvent((int) $event['id'])->findAll();
            $event['min_price'] = $event['tickets'] === [] ? null : min(array_column($event['tickets'], 'price'));
            $event['available'] = array_sum(array_map('available_stock', $event['tickets']));
        }
        unset($event);

        if ($sort === 'price') {
            usort($list, static fn ($a, $b) => ($a['min_price'] ?? PHP_INT_MAX) <=> ($b['min_price'] ?? PHP_INT_MAX));
        }

        return $this->render('events/index', [
            'title'      => 'Daftar Acara',
            'events'     => $list,
            'pager'      => $pager,
            'categories' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
            'search'     => $search,
            'category'   => $category,
            'sort'       => $sort,
        ]);
    }

    public function show(string $slug)
    {
        $eventModel = new EventModel();
        $event      = $eventModel->findBySlug($slug);

        if ($event === null || $event['status'] !== 'published') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        $ticketModel = new TicketCategoryModel();
        $tickets     = $ticketModel->forEvent((int) $event['id'])->findAll();

        $related = $eventModel->published()
            ->where('events.category_id', $event['category_id'])
            ->where('events.id !=', $event['id'])
            ->limit(3)
            ->get()->getResultArray();

        return $this->render('events/show', [
            'title'    => $event['event_name'],
            'event'    => $event,
            'tickets'  => $tickets,
            'related'  => $related,
        ]);
    }
}
