<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/**
 * Mengisi role dan kategori acara kalau tabelnya masih kosong.
 * Aman dijalankan berulang kali, tidak membuat akun atau data demo.
 */
class SeedAwal extends BaseCommand
{
    protected $group       = 'Tiketin';
    protected $name        = 'tiketin:seed-awal';
    protected $description = 'Mengisi role dan kategori acara bawaan jika masih kosong.';
    protected $usage       = 'tiketin:seed-awal';

    public function run(array $params)
    {
        $db     = Database::connect();
        $seeder = Database::seeder();

        foreach (['roles' => 'RoleSeeder', 'event_categories' => 'EventCategorySeeder'] as $table => $class) {
            if ($db->table($table)->countAllResults() > 0) {
                continue;
            }

            $seeder->setSilent(true)->call($class);
            CLI::write("Tabel {$table} diisi.", 'green');
        }

        if (filter_var(getenv('SEED_DEMO') ?: false, FILTER_VALIDATE_BOOLEAN)
            && $db->table('users')->countAllResults() === 0
        ) {
            $seeder->setSilent(true)->call('DemoSeeder');
            CLI::write('Data demo diisi.', 'green');
        }
    }
}
