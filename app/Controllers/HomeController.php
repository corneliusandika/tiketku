<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;

class HomeController extends BaseController
{
    public function index()
    {
        $events   = new EventModel();
        $tickets  = new TicketCategoryModel();
        $search   = trim((string) $this->request->getGet('q'));
        $category = (int) $this->request->getGet('category');

        $builder = $events->published();

        if ($search !== '') {
            $builder->groupStart()
                ->like('events.event_name', $search)
                ->orLike('events.venue', $search)
                ->groupEnd();
        }

        if ($category > 0) {
            $builder->where('events.category_id', $category);
        }

        $list = $builder->orderBy('events.event_date', 'ASC')->limit(9)->get()->getResultArray();

        foreach ($list as &$event) {
            $event['tickets'] = $tickets->forEvent((int) $event['id'])->findAll();
            $event['min_price'] = $event['tickets'] === [] ? null : min(array_column($event['tickets'], 'price'));
            $event['available'] = array_sum(array_map('available_stock', $event['tickets']));
        }
        unset($event);

        return $this->render('home/index', [
            'title'      => 'Beranda',
            'events'     => $list,
            'categories' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
            'search'     => $search,
            'category'   => $category,
            'fullScreen' => true,
        ]);
    }
}
