<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $now  = date('Y-m-d H:i:s');
        $rows = [
            ['role_name' => 'admin', 'description' => 'Super admin dengan akses penuh', 'created_at' => $now, 'updated_at' => $now],
            ['role_name' => 'organizer', 'description' => 'Penyelenggara acara', 'created_at' => $now, 'updated_at' => $now],
            ['role_name' => 'officer', 'description' => 'Petugas validasi tiket', 'created_at' => $now, 'updated_at' => $now],
            ['role_name' => 'customer', 'description' => 'Pelanggan pembeli tiket', 'created_at' => $now, 'updated_at' => $now],
        ];

        $this->db->table('roles')->insertBatch($rows);
    }
}
