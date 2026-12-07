<?php

namespace Tests\Support;

use App\Database\Seeds\RoleSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/**
 * Basis test yang memakai database tiketin_test (MySQL) dengan skema dari migrasi aplikasi.
 * Setiap test mulai dari database bersih, lalu data dibuat lewat helper di bawah.
 */
abstract class TiketinTestCase extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = RoleSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        helper('tiketin');
        cache()->clean();
    }

    protected function makeUser(string $role = 'customer', array $overrides = []): array
    {
        $roleId = (int) $this->db->table('roles')->where('role_name', $role)->get()->getRow('id');
        $now    = date('Y-m-d H:i:s');
        $email  = $overrides['email'] ?? $role . '-' . bin2hex(random_bytes(4)) . '@test.local';

        $this->db->table('users')->insert(array_merge([
            'role_id'    => $roleId,
            'name'       => ucfirst($role) . ' Test',
            'email'      => $email,
            'password'   => password_hash('Password123!', PASSWORD_DEFAULT),
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ], $overrides, ['email' => $email]));

        return $this->db->table('users')->where('id', $this->db->insertID())->get()->getRowArray();
    }

    protected function makeEvent(int $organizerId, array $overrides = []): array
    {
        $categoryId = (int) $this->db->table('event_categories')->select('id')->get()->getRow('id');

        if ($categoryId === 0) {
            $this->db->table('event_categories')->insert([
                'category_name' => 'Musik',
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
            $categoryId = (int) $this->db->insertID();
        }

        $name = $overrides['event_name'] ?? 'Acara Test ' . bin2hex(random_bytes(3));

        $this->db->table('events')->insert(array_merge([
            'organizer_id' => $organizerId,
            'category_id'  => $categoryId,
            'event_name'   => $name,
            'slug'         => url_title($name, '-', true),
            'description'  => 'Deskripsi acara test.',
            'event_date'   => date('Y-m-d', strtotime('+10 days')),
            'start_time'   => '19:00:00',
            'end_time'     => '22:00:00',
            'venue'        => 'Gedung Test',
            'status'       => 'published',
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ], $overrides));

        return $this->db->table('events')->where('id', $this->db->insertID())->get()->getRowArray();
    }

    protected function makeTicket(int $eventId, array $overrides = []): array
    {
        $this->db->table('ticket_categories')->insert(array_merge([
            'event_id'      => $eventId,
            'ticket_name'   => 'Reguler',
            'price'         => 100000,
            'quota'         => 10,
            'reserved_qty'  => 0,
            'sold_qty'      => 0,
            'max_per_order' => 5,
            'status'        => 'active',
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ], $overrides));

        return $this->ticketRow((int) $this->db->insertID());
    }

    protected function ticketRow(int $id): array
    {
        return $this->db->table('ticket_categories')->where('id', $id)->get()->getRowArray();
    }

    protected function bookingRow(int $id): array
    {
        return $this->db->table('bookings')->where('id', $id)->get()->getRowArray();
    }

    protected function assignOfficer(int $eventId, int $officerId): void
    {
        $this->db->table('event_officers')->insert([
            'event_id'    => $eventId,
            'officer_id'  => $officerId,
            'assigned_at' => date('Y-m-d H:i:s'),
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}
