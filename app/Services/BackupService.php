<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

/** Compressed MySQL dumps kept on the private disk (storage/app/private/backups). Needs the `mysqldump` program on the server. */
class BackupService
{
    private const DIR = 'backups';

    public function run(): string
    {
        $cfg = config('database.connections.'.config('database.default'));
        if (($cfg['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException('Backups need the MySQL database driver.');
        }

        $p = new Process(['mysqldump', '--single-transaction', '--routines', '--no-tablespaces', "--host={$cfg['host']}", "--port={$cfg['port']}", "--user={$cfg['username']}", $cfg['database']],
            null, ['MYSQL_PWD' => (string) $cfg['password']]);
        $p->setTimeout(900);
        $p->run();
        if (! $p->isSuccessful()) {
            throw new RuntimeException('mysqldump failed: '.trim($p->getErrorOutput() ?: 'is it installed on this server?'));
        }

        $name = 'hsc-'.now()->format('Ymd-His').'.sql.gz';
        Storage::disk('local')->put(self::DIR.'/'.$name, gzencode($p->getOutput(), 9));
        return $name;
    }

    /** @return Collection<int,array{name:string,size:int,at:\Illuminate\Support\Carbon}> newest first */
    public function list(): Collection
    {
        $d = Storage::disk('local');
        return collect($d->files(self::DIR))->filter(fn ($f) => str_ends_with($f, '.sql.gz'))
            ->map(fn ($f) => ['name' => basename($f), 'size' => $d->size($f), 'at' => \Illuminate\Support\Carbon::createFromTimestamp($d->lastModified($f))])
            ->sortByDesc('at')->values();
    }

    public function path(string $name): ?string
    {
        return preg_match('/^hsc-\d{8}-\d{6}\.sql\.gz$/', $name) && Storage::disk('local')->exists(self::DIR.'/'.$name) ? self::DIR.'/'.$name : null;
    }

    public function prune(int $days): int
    {
        $n = 0;
        foreach ($this->list()->filter(fn ($b) => $b['at']->lt(now()->subDays($days))) as $b) {
            Storage::disk('local')->delete(self::DIR.'/'.$b['name']);
            $n++;
        }
        return $n;
    }
}
