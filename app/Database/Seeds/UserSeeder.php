<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $now   = date('Y-m-d H:i:s');
        $roles = $this->db->table('roles')->get()->getResultArray();
        $map   = [];

        foreach ($roles as $role) {
            $map[$role['role_name']] = $role['id'];
        }

        $users = [
            ['role_id' => $map['admin'], 'name' => 'Admin TIKETIN', 'email' => 'admin@tiketin.id', 'phone' => '081200000001', 'status' => 'active'],
            ['role_id' => $map['organizer'], 'name' => 'Nusantara Event', 'email' => 'organizer@tiketin.id', 'phone' => '081200000002', 'status' => 'active'],
            ['role_id' => $map['officer'], 'name' => 'Petugas Gate Utama', 'email' => 'officer@tiketin.id', 'phone' => '081200000003', 'status' => 'active'],
            ['role_id' => $map['customer'], 'name' => 'Budi Santoso', 'email' => 'customer@tiketin.id', 'phone' => '081200000004', 'status' => 'active'],
        ];

        foreach ($users as &$user) {
            $user['password']   = password_hash('Password123!', PASSWORD_DEFAULT);
            $user['created_at'] = $now;
            $user['updated_at'] = $now;
        }
        unset($user);

        $this->db->table('users')->insertBatch($users);
    }
}
