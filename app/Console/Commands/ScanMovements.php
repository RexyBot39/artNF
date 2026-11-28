<?php

namespace App\Console\Commands;

use App\Services\MovementDetector;
use Illuminate\Console\Command;

class ScanMovements extends Command
{
    protected $signature = 'observatory:scan-movements {--days=180} {--open : Open review records for labels that meet the threshold}';

    protected $description = 'Find labels used by enough independent critics to merit an editorial review';

    public function handle(MovementDetector $detector): int
    {
        $candidates = $detector->candidates(now()->subDays((int) $this->option('days')), now());
        $this->table(['Label', 'Critics', 'Outlets', 'Earlier uses', 'Threshold', 'Dossier'], $candidates->map(fn ($c) => [
            $c['terms']->implode(' / '), $c['independent_writers'], $c['outlets'], $c['baseline_claims'],
            $c['meets_threshold'] ? 'yes' : 'no', $c['existing_movement']?->slug ?? '—',
        ])->all());

        if ($this->option('open')) {
            foreach ($candidates->where('meets_threshold', true)->whereNull('existing_movement') as $c) {
                $m = $detector->openCandidate($c);
                $this->info("Opened candidate dossier: {$m->slug}");
            }
        }

        return self::SUCCESS;
    }
}
