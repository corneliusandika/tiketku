<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $now      = date('Y-m-d H:i:s');
        $roles    = $this->db->table('roles')->get()->getResultArray();
        $roleMap  = [];
        $categories = $this->db->table('event_categories')->get()->getResultArray();

        foreach ($roles as $role) {
            $roleMap[$role['role_name']] = $role['id'];
        }

        $users = $this->db->table('users')->get()->getResultArray();

        if ($users === []) {
            $this->db->table('users')->insertBatch([
                ['role_id' => $roleMap['admin'], 'name' => 'Admin TIKETIN', 'email' => 'admin@tiketin.id', 'phone' => '081200000001', 'status' => 'active', 'password' => password_hash('Password123!', PASSWORD_DEFAULT), 'created_at' => $now, 'updated_at' => $now],
                ['role_id' => $roleMap['organizer'], 'name' => 'Nusantara Event', 'email' => 'organizer@tiketin.id', 'phone' => '081200000002', 'status' => 'active', 'password' => password_hash('Password123!', PASSWORD_DEFAULT), 'created_at' => $now, 'updated_at' => $now],
                ['role_id' => $roleMap['officer'], 'name' => 'Petugas Gate Utama', 'email' => 'officer@tiketin.id', 'phone' => '081200000003', 'status' => 'active', 'password' => password_hash('Password123!', PASSWORD_DEFAULT), 'created_at' => $now, 'updated_at' => $now],
                ['role_id' => $roleMap['customer'], 'name' => 'Budi Santoso', 'email' => 'customer@tiketin.id', 'phone' => '081200000004', 'status' => 'active', 'password' => password_hash('Password123!', PASSWORD_DEFAULT), 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        $users = $this->db->table('users')->get()->getResultArray();
        $userByRole = [];

        foreach ($users as $user) {
            $userByRole[$user['id']] = $user;
        }

        $organizer = $this->db->table('users')->where('email', 'organizer@tiketin.id')->get()->getRowArray();
        $officer   = $this->db->table('users')->where('email', 'officer@tiketin.id')->get()->getRowArray();
        $customer  = $this->db->table('users')->where('email', 'customer@tiketin.id')->get()->getRowArray();

        $events = [
            [
                'category' => 'Seminar & Workshop',
                'name'     => 'Seminar Nasional Teknologi Digital 2026',
                'venue'    => 'Auditorium Utama ITS',
                'address'  => 'Jl. Raya ITS, Keputih, Surabaya',
                'date'     => date('Y-m-d', strtotime('+12 days')),
                'start'    => '09:00:00',
                'end'      => '15:00:00',
                'desc'     => "Seminar tahunan yang membahas tren teknologi digital, keamanan siber, dan adopsi kecerdasan artifisial di industri.",
                'poster'   => 'seminar-nasional-teknologi.jpg',
                'tickets'  => [
                    ['Early Bird', 75000, 50, 2],
                    ['Regular', 125000, 120, 4],
                    ['VIP', 275000, 30, 2],
                ],
            ],
            [
                'category' => 'Konser & Pertunjukan',
                'name'     => 'Nusantara Sound Fest 2026',
                'venue'    => 'Lapangan Bumi Marinir',
                'address'  => 'Jl. Ganesha, Bandung',
                'date'     => date('Y-m-d', strtotime('+25 days')),
                'start'    => '18:00:00',
                'end'      => '23:00:00',
                'desc'     => "Festival musik yang menampilkan musisi nasional dan musisi lokal pilihan dari berbagai genre.",
                'poster'   => 'nusantara-sound-fest.jpg',
                'tickets'  => [
                    ['Festival', 150000, 300, 4],
                    ['Premium', 350000, 100, 2],
                ],
            ],
            [
                'category' => 'Festival & Pameran',
                'name'     => 'Pameran Inovasi Kampus 2026',
                'venue'    => 'Gedung Utama Kampus',
                'address'  => 'Jl. Kampus No. 1, Yogyakarta',
                'date'     => date('Y-m-d', strtotime('+7 days')),
                'start'    => '10:00:00',
                'end'      => '17:00:00',
                'desc'     => "Pameran hasil inovasi mahasiswa dari berbagai perguruan tinggi, dilengkapi demo produk dan diskusi panel.",
                'poster'   => 'pameran-inovasi-kampus.jpg',
                'tickets'  => [
                    ['Pelajar', 25000, 200, 5],
                    ['Umum', 50000, 150, 5],
                ],
            ],
            [
                'category' => 'Kegiatan Komunitas',
                'name'     => 'Komunitas Developer Meetup #12',
                'venue'    => 'Co-Working Space Sabtu',
                'address'  => 'Jl. Malioboro No. 45, Yogyakarta',
                'date'     => date('Y-m-d', strtotime('+3 days')),
                'start'    => '13:00:00',
                'end'      => '16:00:00',
                'desc'     => "Sharing session antar developer: arsitektur aplikasi, testing, dan praktik pengembangan kolaboratif.",
                'poster'   => 'komunitas-developer-meetup.jpg',
                'tickets'  => [
                    ['Reguler', 0, 80, 2],
                ],
            ],
            [
                'category' => 'Kegiatan Pendidikan',
                'name'     => 'Workshop Backend CodeIgniter 4',
                'venue'    => 'Lab Komputer Kampus',
                'address'  => 'Gedung Lab Lantai 3, Surabaya',
                'date'     => date('Y-m-d', strtotime('+18 days')),
                'start'    => '08:30:00',
                'end'      => '16:00:00',
                'desc'     => "Workshop intensif membangun aplikasi web dengan CodeIgniter 4, mulai dari routing, model, hingga deployment.",
                'poster'   => 'workshop-codeigniter.jpg',
                'tickets'  => [
                    ['Mahasiswa', 60000, 40, 1],
                    ['Umum', 120000, 20, 1],
                ],
            ],
        ];

        $ticketCategories = [];

        foreach ($events as $index => $row) {
            $categoryId = null;

            foreach ($categories as $category) {
                if ($category['category_name'] === $row['category']) {
                    $categoryId = $category['id'];
                }
            }

            $slug = url_title($row['name'], '-', true);

            $this->db->table('events')->insert([
                'organizer_id' => $organizer['id'],
                'category_id'  => $categoryId,
                'event_name'   => $row['name'],
                'slug'         => $slug,
                'description'  => $row['desc'],
                'poster'       => $row['poster'] ?? null,
                'event_date'   => $row['date'],
                'start_time'   => $row['start'],
                'end_time'     => $row['end'],
                'venue'        => $row['venue'],
                'address'      => $row['address'],
                'status'       => 'published',
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);

            $eventId = (int) $this->db->insertID();

            foreach ($row['tickets'] as [$name, $price, $quota, $max]) {
                $this->db->table('ticket_categories')->insert([
                    'event_id'      => $eventId,
                    'ticket_name'   => $name,
                    'price'         => $price,
                    'quota'         => $quota,
                    'reserved_qty'  => 0,
                    'sold_qty'      => 0,
                    'max_per_order' => $max,
                    'status'        => 'active',
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }

            $assigned = $this->db->table('event_officers')
                ->where('event_id', $eventId)
                ->where('officer_id', $officer['id'])
                ->countAllResults();

            if ($assigned === 0) {
                $this->db->table('event_officers')->insert([
                    'event_id'    => $eventId,
                    'officer_id'  => $officer['id'],
                    'assigned_at' => $now,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }
    }
}
