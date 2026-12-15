<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Backup database MySQL/MariaDB ke writable/backups memakai mysqldump.
 *
 * Contoh jadwal harian pukul 02.00:
 *   0 2 * * * cd /var/www/tiketin && php spark db:backup --keep 14
 */
class BackupDatabase extends BaseCommand
{
    protected $group       = 'Tiketin';
    protected $name        = 'db:backup';
    protected $description = 'Membuat file backup SQL database ke writable/backups.';
    protected $usage       = 'db:backup [--keep jumlah]';
    protected $options     = [
        '--keep' => 'Jumlah file backup terbaru yang disimpan (default 14).',
    ];

    public function run(array $params)
    {
        $db   = config('Database')->{config('Database')->defaultGroup};
        $dir  = WRITEPATH . 'backups';
        $keep = max(1, (int) (CLI::getOption('keep') ?? 14));

        if (! is_dir($dir) && ! mkdir($dir, 0750, true)) {
            CLI::error('Folder ' . $dir . ' tidak bisa dibuat.');

            return EXIT_ERROR;
        }

        $file = $dir . DIRECTORY_SEPARATOR . $db['database'] . '-' . date('Ymd-His') . '.sql';

        // Password dikirim lewat environment variable, bukan argumen, supaya tidak terlihat di daftar proses.
        $command = sprintf(
            '%s --host=%s --port=%d --user=%s --single-transaction --no-tablespaces --routines --default-character-set=utf8mb4 %s',
            escapeshellarg(tiketin_config()->mysqldumpPath),
            escapeshellarg((string) $db['hostname']),
            (int) ($db['port'] ?: 3306),
            escapeshellarg((string) $db['username']),
            escapeshellarg((string) $db['database'])
        );

        $process = proc_open($command, [1 => ['file', $file, 'w'], 2 => ['pipe', 'w']], $pipes, null, array_merge(getenv(), ['MYSQL_PWD' => (string) $db['password']]));

        if (! is_resource($process)) {
            CLI::error('mysqldump tidak bisa dijalankan. Atur path lewat tiketin.mysqldumpPath di .env.');

            return EXIT_ERROR;
        }

        $error = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exit = proc_close($process);

        if ($exit !== 0 || ! is_file($file) || filesize($file) === 0) {
            @unlink($file);
            CLI::error('Backup gagal: ' . trim((string) $error));

            return EXIT_ERROR;
        }

        $backups = glob($dir . DIRECTORY_SEPARATOR . $db['database'] . '-*.sql') ?: [];
        rsort($backups);

        foreach (array_slice($backups, $keep) as $old) {
            @unlink($old);
        }

        CLI::write('Backup tersimpan: ' . $file . ' (' . number_format(filesize($file) / 1024, 1) . ' KB)', 'green');

        return EXIT_SUCCESS;
    }
}
