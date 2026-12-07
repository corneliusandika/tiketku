<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Data peserta per tiket (nama dan email) yang diisi saat checkout.
 * Disimpan sebagai JSON dan dipakai saat e-ticket diterbitkan setelah pembayaran lunas.
 */
class AddAttendeesToBookingItems extends Migration
{
    public function up()
    {
        $this->forge->addColumn('booking_items', [
            'attendees' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'subtotal',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('booking_items', 'attendees');
    }
}
