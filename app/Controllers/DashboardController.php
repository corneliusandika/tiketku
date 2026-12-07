<?php

namespace App\Controllers;

use App\Services\ReportService;

class DashboardController extends BaseController
{
    /**
     * /dashboard mengarahkan pengguna ke dashboard sesuai role.
     */
    public function redirect()
    {
        $user = current_user();

        return match ($user['role_name']) {
            'admin', 'organizer' => redirect()->to('/admin/dashboard'),
            'officer'            => redirect()->to('/officer/scan'),
            default              => redirect()->to('/customer/dashboard'),
        };
    }

    /**
     * /admin/dashboard: Super Admin melihat seluruh sistem, organizer hanya acaranya.
     */
    public function index()
    {
        $user    = current_user();
        $reports = new ReportService();

        if ($user['role_name'] === 'admin') {
            return $this->render('dashboard/admin', [
                'title'          => 'Dashboard Admin',
                'stats'          => $reports->dashboardStats(),
                'chart'          => $reports->salesChart(null, 14),
                'recentBookings' => $reports->recentBookings(8),
                'popularEvents'  => $reports->popularEvents(5),
                'attendance'     => $reports->attendanceSummary(null, 5),
            ]);
        }

        $organizerId = (int) $user['id'];

        return $this->render('dashboard/organizer', [
            'title'          => 'Dashboard Organizer',
            'stats'          => $reports->organizerStats($organizerId),
            'chart'          => $reports->salesChart($organizerId, 14),
            'recentBookings' => $reports->recentBookings(8, $organizerId),
            'myEvents'       => $reports->events($organizerId),
            'attendance'     => $reports->attendanceSummary($organizerId, 5),
        ]);
    }
}
