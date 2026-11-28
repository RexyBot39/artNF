<?php

namespace App\Console\Commands;

use App\Models\Source;
use App\Services\IngestPipeline;
use Illuminate\Console\Command;
use RuntimeException;

/** Issue-based or batch import of an approved source (plan §8). */
class ImportSource extends Command
{
    protected $signature = 'observatory:import {source : Source slug} {file : Path to a JSON payload}';

    protected $description = 'Import an issue or batch of items for a licensed source, applying its recorded rights';

    public function handle(IngestPipeline $pipeline): int
    {
        $source = Source::where('slug', $this->argument('source'))->first();
        if (! $source) {
            $this->error('Unknown source.');

            return self::FAILURE;
        }
        $payload = json_decode((string) @file_get_contents($this->argument('file')), true);
        if (! is_array($payload)) {
            $this->error('The file is not valid JSON.');

            return self::FAILURE;
        }

        try {
            $report = $pipeline->import($source, $payload);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Created', 'Duplicates', 'Syndicated', 'Text dropped (no licence)', 'Needs review'], [[
            $report['created'], $report['duplicates'], $report['syndicated'], $report['text_dropped'], count($report['needs_review']),
        ]]);
        foreach ($report['needs_review'] as $r) {
            $this->line("  review: “{$r['name']}” in document {$r['document_id']} — {$r['status']}".($r['candidates'] ? ' ('.implode(', ', $r['candidates']).')' : ''));
        }

        return self::SUCCESS;
    }
}
