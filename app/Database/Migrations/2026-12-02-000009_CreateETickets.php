<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateETickets extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'booking_item_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'ticket_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'attendee_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'attendee_email' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'qr_token' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['valid', 'used', 'cancelled'],
                'default'    => 'valid',
            ],
            'issued_at' => [
                'type' => 'DATETIME',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ticket_code');
        $this->forge->addUniqueKey('qr_token');
        $this->forge->addKey('booking_item_id');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('booking_item_id', 'booking_items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('e_tickets', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('e_tickets', true);
    }
}
