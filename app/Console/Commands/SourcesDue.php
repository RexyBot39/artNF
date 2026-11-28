<?php

namespace App\Console\Commands;

use App\Models\Source;
use Illuminate\Console\Command;

/**
 * Lists licensed sources whose check interval has elapsed, and flags those
 * overdue by more than twice their interval. Feed fetchers hook in here as
 * each source's integration is built.
 */
class SourcesDue extends Command
{
    protected $signature = 'observatory:sources-due';

    protected $description = 'Report licensed sources due for a check and any that are overdue';

    public function handle(): int
    {
        $rows = Source::where('rights_status', 'licensed')->whereNotNull('check_interval_minutes')->get()
            ->filter(fn (Source $s) => ! $s->last_successful_check_at || $s->last_successful_check_at->lt(now()->subMinutes($s->check_interval_minutes)))
            ->map(fn (Source $s) => [$s->slug, $s->ingest_method, $s->check_interval_minutes.' min',
                $s->last_successful_check_at?->diffForHumans() ?? 'never', $s->isStale() ? 'OVERDUE' : 'due']);

        if ($rows->isEmpty()) {
            $this->info('All licensed feeds are within their check interval.');

            return self::SUCCESS;
        }
        $this->table(['Source', 'Method', 'Interval', 'Last success', 'State'], $rows->values()->all());

        return self::SUCCESS;
    }
}
