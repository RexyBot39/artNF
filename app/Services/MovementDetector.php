<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Movement;
use App\Models\MovementTerm;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Plan §5. Pilot heuristic: flag a candidate when at least three independent
 * writers across two outlets connect related practices under a shared label in
 * the window. Artist and curator statements are counted as distinct voices,
 * never as independent critics. Reprints contribute one originating account.
 */
class MovementDetector
{
    public function __construct(
        public int $minWriters = 3,
        public int $minOutlets = 2,
    ) {}

    public static function normalize(string $term): string
    {
        $t = Str::of($term)->lower()->ascii()->replaceMatches('/[^a-z0-9 ]+/', ' ')->squish()->toString();

        return preg_replace('/(?<=\w)(isms?|ists?)$/', 'ism', $t) ?? $t;
    }

    /** @return Collection<int, array> */
    public function candidates(CarbonInterface $from, CarbonInterface $to): Collection
    {
        $claims = Claim::with(['document.source', 'writer', 'artists'])
            ->whereNotNull('label_term')
            ->where('status', '!=', 'retracted')
            ->get();

        $aliasMap = MovementTerm::with('movement')->get()
            ->mapWithKeys(fn ($t) => [self::normalize($t->term) => $t->movement]);

        return $claims->groupBy(fn (Claim $c) => self::normalize($c->label_term))
            ->map(function (Collection $group, string $key) use ($from, $to, $aliasMap) {
                $inWindow = $group->filter(fn (Claim $c) => $c->document->published_on?->between($from, $to));
                $critics = $inWindow->where('speaker_role', 'critic');
                $originals = $critics->unique(fn (Claim $c) => $c->writer_id.'|'.$c->document->originatingId());

                $writers = $originals->pluck('writer_id')->filter()->unique();
                $outlets = $originals->map(fn (Claim $c) => $c->document->source_id)->unique();
                $oldest = $group->sortBy(fn (Claim $c) => $c->document->published_on)->first();

                return [
                    'key' => $key,
                    'terms' => $group->pluck('label_term')->unique()->values(),
                    'existing_movement' => $aliasMap[$key] ?? null,
                    'independent_writers' => $writers->count(),
                    'outlets' => $outlets->count(),
                    'window_claims' => $inWindow->count(),
                    'baseline_claims' => $group->filter(fn (Claim $c) => $c->document->published_on?->lt($from))->count(),
                    'other_voices' => $inWindow->where('speaker_role', '!=', 'critic')->countBy('speaker_role')->all(),
                    'stances' => $inWindow->countBy('stance')->all(),
                    'artists' => $inWindow->flatMap->artists->unique('id')->values(),
                    'oldest_in_archive' => $oldest?->document,
                    'meets_threshold' => $writers->count() >= $this->minWriters && $outlets->count() >= $this->minOutlets,
                ];
            })
            ->filter(fn ($c) => $c['window_claims'] > 0)
            ->sortByDesc(fn ($c) => [$c['meets_threshold'], $c['independent_writers']])
            ->values();
    }

    /** Opens a movement record in the review queue for a flagged term. */
    public function openCandidate(array $candidate, bool $editorNominated = false): Movement
    {
        if ($candidate['existing_movement']) {
            return $candidate['existing_movement'];
        }
        $label = $candidate['terms']->first();
        $proposedByCritic = ($candidate['stances']['proposes'] ?? 0) > 0;
        $movement = Movement::create([
            'name' => Str::title($label),
            'slug' => Str::slug($label).'-'.Str::lower(Str::random(4)),
            'label_kind' => $proposedByCritic ? 'critic_proposed' : 'algorithmic_theme',
            'status' => 'candidate',
            'editor_nominated' => $editorNominated,
        ]);
        foreach ($candidate['terms'] as $t) {
            $movement->terms()->firstOrCreate(['term' => $t]);
        }
        $claimIds = Claim::whereNotNull('label_term')->get()
            ->filter(fn ($c) => self::normalize($c->label_term) === $candidate['key'])
            ->mapWithKeys(fn ($c) => [$c->id => ['is_counterexample' => in_array($c->stance, ['disputes', 'rejects'], true)]]);
        $movement->claims()->syncWithoutDetaching($claimIds->all());

        return $movement;
    }
}
