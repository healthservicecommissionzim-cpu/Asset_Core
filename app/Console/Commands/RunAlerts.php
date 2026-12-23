<?php

namespace App\Console\Commands;

use App\Services\AlertService;
use Illuminate\Console\Command;

class RunAlerts extends Command
{
    protected $signature = 'alerts:run';
    protected $description = 'Check warranties, licences, insurance, returns, stock and maintenance, and notify the right people';

    public function handle(AlertService $alerts): int
    {
        $counts = $alerts->run();
        $this->info($counts ? 'Raised: '.collect($counts)->map(fn ($n, $t) => "{$t} {$n}")->join(', ') : 'Nothing new to report.');
        return self::SUCCESS;
    }
}
