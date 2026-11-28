<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Source;
use App\Models\SourceCheck;
use App\Models\Writer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Plan §8 pipeline: source registry → approved import → rights check →
 * classification and deduplication → claims → artist matching → review.
 *
 * Every rights decision is taken from the source record, never from the
 * payload: text is dropped unless processing is licensed, excerpts unless
 * display is licensed.
 */
class IngestPipeline
{
    public function __construct(private ArtistMatcher $matcher) {}

    /**
     * @param  array{issue?: array, items: array<int, array>}  $payload
     * @return array{created: int, duplicates: int, syndicated: int, text_dropped: int, needs_review: array, issue_id: ?int}
     */
    public function import(Source $source, array $payload): array
    {
        if (in_array($source->rights_status, ['declined', 'paused'], true)) {
            throw new RuntimeException("Source {$source->slug} is {$source->rights_status}; nothing may be imported.");
        }
        if ($source->rights_status === 'target') {
            throw new RuntimeException("Source {$source->slug} has no agreed terms yet; record the permitted uses before importing.");
        }

        $report = ['created' => 0, 'duplicates' => 0, 'syndicated' => 0, 'text_dropped' => 0, 'needs_review' => [], 'issue_id' => null];

        DB::transaction(function () use ($source, $payload, &$report) {
            $issue = null;
            if (! empty($payload['issue'])) {
                $issue = $source->issues()->updateOrCreate(
                    ['label' => $payload['issue']['label']],
                    [
                        'period_start' => $payload['issue']['period_start'],
                        'period_end' => $payload['issue']['period_end'],
                        'expected_item_count' => $payload['issue']['expected_item_count'] ?? null,
                    ],
                );
                $report['issue_id'] = $issue->id;
            }

            foreach ($payload['items'] ?? [] as $item) {
                $this->importItem($source, $issue, $item, $report);
            }

            if ($issue) {
                $issue->coverage_status = match (true) {
                    count($payload['items'] ?? []) === 0 => 'quiet',
                    $source->access_depth !== 'full_text' => 'limited_access',
                    $issue->expected_item_count && $issue->documents()->count() < $issue->expected_item_count => 'missed',
                    default => 'complete',
                };
                $issue->save();
            }

            SourceCheck::create([
                'source_id' => $source->id, 'checked_at' => now(), 'succeeded' => true,
                'items_found' => count($payload['items'] ?? []),
                'message' => "{$report['created']} created, {$report['duplicates']} duplicates",
            ]);
            $source->forceFill(['last_successful_check_at' => now()])->save();
        });

        return $report;
    }

    private function importItem(Source $source, $issue, array $item, array &$report): void
    {
        $text = $item['text'] ?? null;
        if ($text !== null && ! $source->may_process_text) {
            $text = null;
            $report['text_dropped']++;
        }
        $hashBasis = $text ?? (mb_strtolower(trim($item['title'])).'|'.($item['author'] ?? ''));
        $hash = hash('sha256', preg_replace('/\s+/', ' ', mb_strtolower($hashBasis)));

        $sameUrl = ! empty($item['url']) ? Document::where('url', $item['url'])->first() : null;
        if ($sameUrl) {
            $report['duplicates']++;

            return;
        }

        $origin = null;
        if (! empty($item['syndicated_from_url'])) {
            $origin = Document::where('url', $item['syndicated_from_url'])->first();
        }
        $origin ??= Document::where('content_hash', $hash)->where('source_id', '!=', $source->id)->orderBy('first_seen_at')->first();
        if ($origin) {
            $report['syndicated']++;
        }

        $writer = ! empty($item['author']) ? Writer::firstOrCreate(['name' => $item['author']], ['primary_role' => $item['author_role'] ?? 'critic']) : null;

        $doc = Document::create([
            'source_id' => $source->id,
            'source_issue_id' => $issue?->id,
            'writer_id' => $writer?->id,
            'title' => $item['title'],
            'url' => $item['url'] ?? null,
            'article_type' => $item['article_type'] ?? 'news',
            'is_cover' => (bool) ($item['is_cover'] ?? false),
            'is_sponsored' => (bool) ($item['is_sponsored'] ?? false) || ($item['article_type'] ?? null) === 'sponsored',
            'is_contributor_opinion' => (bool) ($item['is_contributor_opinion'] ?? false),
            'language' => $item['language'] ?? $source->language ?? 'en',
            'published_on' => isset($item['published_on']) ? Carbon::parse($item['published_on']) : null,
            'first_seen_at' => now(),
            'central_argument' => $item['central_argument'] ?? null,
            'summary' => $item['summary'] ?? null,
            'access_level' => $text ? 'full_text' : ($source->access_depth === 'abstract' ? 'abstract' : 'metadata'),
            'origin_document_id' => $origin?->originatingId(),
            'content_hash' => $hash,
        ]);
        $report['created']++;

        foreach ($item['mentions'] ?? [] as $m) {
            $res = $this->matcher->match($m['name'], array_intersect_key($m, array_flip(['birth_year', 'based_in'])));
            if (in_array($res['status'], ['matched', 'probable'], true)) {
                $doc->mentions()->firstOrCreate(
                    ['artist_id' => $res['artist']->id, 'work_id' => null],
                    ['prominence' => $m['prominence'] ?? 'passing',
                        'match_status' => $res['status'] === 'matched' ? 'auto' : 'ambiguous',
                        'match_confidence' => $res['confidence']],
                );
            }
            if ($res['status'] === 'ambiguous') {
                // One review row per candidate; an editor confirms one and rejects the rest.
                foreach ($res['candidates'] as $candidate) {
                    $doc->mentions()->firstOrCreate(
                        ['artist_id' => $candidate->id, 'work_id' => null],
                        ['prominence' => $m['prominence'] ?? 'passing', 'match_status' => 'ambiguous', 'match_confidence' => $res['confidence']],
                    );
                }
            }
            if ($res['status'] !== 'matched') {
                $report['needs_review'][] = ['document_id' => $doc->id, 'name' => $m['name'], 'status' => $res['status'],
                    'candidates' => $res['candidates']->pluck('display_name')->all()];
            }
        }

        // Claims are derived from text, so they need the processing right.
        if ($source->may_process_text) {
            foreach ($item['claims'] ?? [] as $c) {
                $claim = $doc->claims()->create([
                    'writer_id' => $writer?->id,
                    'speaker_role' => $c['speaker_role'] ?? ($writer?->primary_role ?? 'critic'),
                    'claim_text' => $c['claim_text'],
                    'excerpt' => $source->may_display_excerpt ? ($c['excerpt'] ?? null) : null,
                    'original_language' => $c['original_language'] ?? $doc->language,
                    'original_text' => $c['original_text'] ?? null,
                    'translation' => $c['translation'] ?? null,
                    'stance' => $c['stance'] ?? 'neutral',
                    'label_term' => $c['label_term'] ?? null,
                    'extracted_by' => $c['extracted_by'] ?? 'human',
                    'extractor_version' => $c['extractor_version'] ?? null,
                    'input_document_version' => $doc->version ?? 1,
                    'status' => 'in_review',
                ]);
                $claim->artists()->sync($doc->mentions()->pluck('artist_id'));
            }
        }
    }
}
