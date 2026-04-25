<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class DatabaseBackupCommand extends Command
{
    protected $signature = 'db:backup
                            {--disk= : Disco de destino (default: config backup.disk)}
                            {--path= : Pasta de destino (default: config backup.path)}
                            {--retention-days= : Dias de retencao (default: config backup.retention_days)}';

    protected $description = 'Gera backup SQL do banco e salva no storage com retenção automática';

    public function handle(): int
    {
        $connectionName = (string) config('database.default', 'mysql');
        $connection = (array) config("database.connections.{$connectionName}", []);

        if (($connection['driver'] ?? null) !== 'mysql') {
            $this->error('O comando db:backup atualmente suporta apenas conexões MySQL.');

            return self::FAILURE;
        }

        $host = (string) ($connection['host'] ?? '127.0.0.1');
        $port = (string) ($connection['port'] ?? '3306');
        $database = (string) ($connection['database'] ?? '');
        $username = (string) ($connection['username'] ?? '');
        $password = (string) ($connection['password'] ?? '');

        if ($database === '' || $username === '') {
            $this->error('Configuração de banco incompleta para backup (database/username).');

            return self::FAILURE;
        }

        $disk = (string) ($this->option('disk') ?: config('backup.disk', 'local'));
        $basePath = trim((string) ($this->option('path') ?: config('backup.path', 'backups/database')), '/');
        $retentionDays = (int) ($this->option('retention-days') ?: config('backup.retention_days', 14));

        $timestamp = now()->format('Ymd_His');
        $fileName = sprintf('%s_%s.sql.gz', $database, $timestamp);
        $storagePath = $basePath . '/' . $fileName;

        $tempFile = tempnam(sys_get_temp_dir(), 'db-backup-');
        if ($tempFile === false) {
            $this->error('Não foi possível criar arquivo temporário para o backup.');

            return self::FAILURE;
        }

        $dumpFile = $tempFile . '.sql';
        @rename($tempFile, $dumpFile);

        $command = [
            $this->resolveMysqlDumpBinary(),
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
            '--set-gtid-purged=OFF',
            '--host=' . $host,
            '--port=' . $port,
            '--user=' . $username,
            $database,
        ];

        $process = new Process($command);
        $process->setTimeout((int) config('backup.timeout_seconds', 600));
        $process->setEnv([
            'MYSQL_PWD' => $password,
        ]);
        $process->run();

        if (! $process->isSuccessful()) {
            @unlink($dumpFile);
            $this->error('Falha ao executar mysqldump. Verifique se o cliente MySQL está instalado no ambiente.');
            $this->line(trim($process->getErrorOutput()) !== '' ? trim($process->getErrorOutput()) : trim($process->getOutput()));

            return self::FAILURE;
        }

        file_put_contents($dumpFile, $process->getOutput());

        $rawDump = file_get_contents($dumpFile);
        @unlink($dumpFile);

        if (! is_string($rawDump) || $rawDump === '') {
            $this->error('Dump vazio ou inválido. Backup abortado.');

            return self::FAILURE;
        }

        $gzDump = gzencode($rawDump, 6);

        if (! is_string($gzDump) || $gzDump === '') {
            $this->error('Falha ao compactar backup.');

            return self::FAILURE;
        }

        Storage::disk($disk)->put($storagePath, $gzDump);

        $this->cleanupOldBackups($disk, $basePath, $database, $retentionDays);

        $sizeKb = number_format(strlen($gzDump) / 1024, 2, ',', '.');
        $this->info("Backup salvo em {$disk}:{$storagePath} ({$sizeKb} KB)");

        return self::SUCCESS;
    }

    private function resolveMysqlDumpBinary(): string
    {
        $configuredBinary = trim((string) env('MYSQLDUMP_BINARY', ''));

        if ($configuredBinary !== '') {
            return $configuredBinary;
        }

        $candidates = [
            'mysqldump',
            'C:\\xampp\\mysql\\bin\\mysqldump.exe',
            'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe',
            'C:\\Program Files\\MariaDB 11.0\\bin\\mysqldump.exe',
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === 'mysqldump' || is_file($candidate)) {
                return $candidate;
            }
        }

        return 'mysqldump';
    }

    private function cleanupOldBackups(string $disk, string $basePath, string $database, int $retentionDays): void
    {
        if ($retentionDays <= 0) {
            return;
        }

        $cutoff = Carbon::now()->subDays($retentionDays);
        $files = Storage::disk($disk)->files($basePath);

        foreach ($files as $file) {
            $name = basename($file);

            if (! str_starts_with($name, $database . '_') || ! str_ends_with($name, '.sql.gz')) {
                continue;
            }

            $timestamp = substr($name, strlen($database) + 1, 15);
            $date = Carbon::createFromFormat('Ymd_His', $timestamp);

            if ($date === false || $date->lessThan($cutoff)) {
                Storage::disk($disk)->delete($file);
            }
        }
    }
}
