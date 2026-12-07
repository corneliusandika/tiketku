<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Membatalkan booking pending yang melewati batas waktu pembayaran dan melepas stoknya.
 *
 * Jadwalkan tiap menit, contoh crontab:
 *   * * * * * cd /var/www/tiketin && php spark bookings:expire >> /dev/null 2>&1
 */
class ExpireBookings extends BaseCommand
{
    protected $group       = 'Tiketin';
    protected $name        = 'bookings:expire';
    protected $description = 'Menandai booking yang lewat batas pembayaran sebagai expired dan melepas stok tiket.';
    protected $usage       = 'bookings:expire';

    public function run(array $params)
    {
        $count = (new BookingService())->expireOverdue();

        CLI::write(date('Y-m-d H:i:s') . ' - ' . $count . ' booking kedaluwarsa diproses.', $count > 0 ? 'yellow' : 'green');
    }
}
