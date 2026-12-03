<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup {--keep= : Jumlah file backup terbaru yang disimpan}';

    protected $description = 'Backup database aplikasi ke folder backup, lalu hapus file lama';

    public function handle(): int
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        if (! in_array($config['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            $this->error('Backup ini hanya mendukung koneksi MySQL/MariaDB.');

            return self::FAILURE;
        }

        $directory = rtrim((string) config('database.backup.path'), '/');
        $keep = max(1, (int) ($this->option('keep') ?? config('database.backup.keep')));

        if (! File::isDirectory($directory) && ! File::makeDirectory($directory, 0700, true)) {
            $this->error("Tidak bisa membuat folder backup: {$directory}");

            return self::FAILURE;
        }

        $arguments = [
            (string) config('database.backup.binary'),
            '--user='.$config['username'],
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--single-transaction',
            '--quick',
            '--triggers',
            '--default-character-set=utf8mb4',
        ];

        if (! empty($config['unix_socket'])) {
            $arguments[] = '--socket='.$config['unix_socket'];
        }

        $arguments[] = $config['database'];

        // Password lewat environment supaya tidak terlihat di daftar proses.
        $process = new Process($arguments, base_path(), [
            'MYSQL_PWD' => (string) ($config['password'] ?? ''),
        ]);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->error(trim($process->getErrorOutput()) ?: 'mysqldump gagal tanpa pesan error.');

            return self::FAILURE;
        }

        // shortcut: seluruh dump dimuat ke memori, pindah ke stream kalau database membesar.
        $sql = $process->getOutput();

        if ($sql === '') {
            $this->error('mysqldump menghasilkan file kosong.');

            return self::FAILURE;
        }

        $file = $directory.'/kawan_tenang-'.now()->format('Y-m-d_His').'.sql.gz';

        if (file_put_contents($file, gzencode($sql, 9)) === false) {
            $this->error("Gagal menulis backup: {$file}");

            return self::FAILURE;
        }

        @chmod($file, 0600);

        $old = glob($directory.'/kawan_tenang-*.sql.gz') ?: [];
        rsort($old, SORT_STRING);

        foreach (array_slice($old, $keep) as $expired) {
            @unlink($expired);
        }

        $this->info('Backup tersimpan: '.$file);
        $this->line('Ukuran: '.number_format(filesize($file) / 1024, 1).' KB · disimpan maksimal '.$keep.' file.');

        return self::SUCCESS;
    }
}
