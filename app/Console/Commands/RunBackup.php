<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use App\Support\Settings;
use Illuminate\Console\Command;

class RunBackup extends Command
{
    protected $signature = 'backups:run';
    protected $description = 'Dump the database to a compressed file and delete backups older than the retention period';

    public function handle(BackupService $backups): int
    {
        try {
            $name = $backups->run();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        $pruned = $backups->prune((int) Settings::get('backup_retention_days', 14));
        $this->info("Backup {$name} written. Removed {$pruned} old backup(s).");
        return self::SUCCESS;
    }
}
