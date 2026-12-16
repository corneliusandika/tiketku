<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

/**
 * Membuat akun Super Admin dari terminal server.
 * Kalau email sudah terdaftar, akun itu dijadikan admin dan password-nya diganti.
 */
class BuatAdmin extends BaseCommand
{
    protected $group       = 'Tiketin';
    protected $name        = 'tiketin:admin';
    protected $description = 'Membuat akun admin, atau mengganti password admin yang lupa.';
    protected $usage       = 'tiketin:admin';
    protected $options     = [
        '--name'  => 'Nama admin (kalau kosong akan ditanya)',
        '--email' => 'Email admin (kalau kosong akan ditanya)',
    ];

    public function run(array $params)
    {
        helper('tiketin');

        $name  = $params['name'] ?? CLI::getOption('name');
        $email = $params['email'] ?? CLI::getOption('email');

        $name  = trim((string) (is_string($name) ? $name : CLI::prompt('Nama admin', null, 'required|min_length[3]|max_length[120]')));
        $email = strtolower(trim((string) (is_string($email) ? $email : CLI::prompt('Email admin', null, 'required|valid_email|max_length[150]'))));

        if (mb_strlen($name) < 3 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            CLI::error('Nama minimal 3 huruf dan email harus valid.');

            return EXIT_ERROR;
        }

        // Password dari environment variable hanya untuk pemasangan otomatis/uji.
        $password = (string) getenv('ADMIN_PASSWORD');

        while ($password === '') {
            $first = $this->hiddenInput('Password (min. 8, huruf besar, kecil, angka, simbol)');

            if (! is_strong_password($first)) {
                CLI::error('Password belum memenuhi syarat, ulangi.');

                continue;
            }

            if ($first !== $this->hiddenInput('Ketik ulang password')) {
                CLI::error('Password tidak sama, ulangi.');

                continue;
            }

            $password = $first;
        }

        if (! is_strong_password($password)) {
            CLI::error('Password belum memenuhi syarat.');

            return EXIT_ERROR;
        }

        $db   = Database::connect();
        $role = $db->table('roles')->where('role_name', 'admin')->get()->getRowArray();

        if ($role === null) {
            CLI::error('Role admin belum ada. Jalankan "php spark tiketin:seed-awal" dulu.');

            return EXIT_ERROR;
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'role_id'    => $role['id'],
            'name'       => $name,
            'password'   => password_hash($password, PASSWORD_DEFAULT),
            'status'     => 'active',
            'deleted_at' => null,
            'updated_at' => $now,
        ];

        $existing = $db->table('users')->where('email', $email)->get()->getRowArray();

        if ($existing !== null) {
            $db->table('users')->where('id', $existing['id'])->update($data);
            CLI::write("Akun {$email} sekarang admin dengan password baru.", 'green');
        } else {
            $db->table('users')->insert($data + ['email' => $email, 'created_at' => $now]);
            CLI::write("Admin {$email} dibuat. Silakan login di situs.", 'green');
        }

        return EXIT_SUCCESS;
    }

    private function hiddenInput(string $label): string
    {
        CLI::print($label . ': ');

        $hide = ! CLI::isWindows() && stream_isatty(STDIN);

        if ($hide) {
            shell_exec('stty -echo');
        }

        $value = trim((string) fgets(STDIN));

        if ($hide) {
            shell_exec('stty echo');
            CLI::newLine();
        }

        return $value;
    }
}
