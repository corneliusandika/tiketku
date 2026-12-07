<?php

namespace App\Controllers;

use App\Services\BookingService;
use App\Services\ReportService;

class DevController extends BaseController
{
    public function expireBookings()
    {
        if (ENVIRONMENT === 'production') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $count = (new BookingService())->expireOverdue();

        return $this->response->setJSON([
            'success' => true,
            'message' => $count . ' booking kedaluwarsa diproses.',
        ]);
    }
}
