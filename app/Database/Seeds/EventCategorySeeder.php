<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class EventCategorySeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $categories = [
            ['category_name' => 'Seminar & Workshop', 'description' => 'Seminar, workshop, dan pelatihan', 'created_at' => $now, 'updated_at' => $now],
            ['category_name' => 'Konser & Pertunjukan', 'description' => 'Konser musik, teater, dan pertunjukan seni', 'created_at' => $now, 'updated_at' => $now],
            ['category_name' => 'Kegiatan Pendidikan', 'description' => 'Kegiatan akademik dan pendidikan', 'created_at' => $now, 'updated_at' => $now],
            ['category_name' => 'Festival & Pameran', 'description' => 'Festival, pameran, dan bazar', 'created_at' => $now, 'updated_at' => $now],
            ['category_name' => 'Kegiatan Komunitas', 'description' => 'Kegiatan komunitas dan sosial', 'created_at' => $now, 'updated_at' => $now],
        ];

        $this->db->table('event_categories')->insertBatch($categories);
    }
}
