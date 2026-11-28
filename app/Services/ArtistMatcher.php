<?php

namespace App\Services;

use App\Models\Artist;
use App\Models\ArtistAlias;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Plan §8 and §10. Matches a name string to artists using display names,
 * aliases and transliterations. Homonyms and fuzzy matches go to review; the
 * matcher never silently picks one of several candidates.
 */
class ArtistMatcher
{
    public const FUZZY_THRESHOLD = 0.88;

    public static function normalize(string $name): string
    {
        return Str::of($name)->ascii()->lower()->replaceMatches('/[^a-z0-9 ]+/', ' ')->squish()->toString();
    }

    /**
     * @param  array{birth_year?: ?int, based_in?: ?string}  $context  Disambiguating hints from the source.
     * @return array{status: 'matched'|'ambiguous'|'probable'|'none', artist: ?Artist, candidates: Collection, confidence: float}
     */
    public function match(string $name, array $context = []): array
    {
        $needle = self::normalize($name);
        $index = $this->index();

        $exact = $index->filter(fn ($row) => $row['key'] === $needle)->pluck('artist_id')->unique();
        if ($exact->isNotEmpty()) {
            $candidates = Artist::whereIn('id', $exact)->get();
            if ($candidates->count() > 1) {
                $narrowed = $this->disambiguate($candidates, $context);
                if ($narrowed->count() === 1) {
                    return ['status' => 'matched', 'artist' => $narrowed->first(), 'candidates' => $candidates, 'confidence' => 0.9];
                }

                return ['status' => 'ambiguous', 'artist' => null, 'candidates' => $candidates, 'confidence' => 0.0];
            }

            return ['status' => 'matched', 'artist' => $candidates->first(), 'candidates' => $candidates, 'confidence' => 1.0];
        }

        $scored = $index->map(function ($row) use ($needle) {
            similar_text($needle, $row['key'], $pct);

            return $row + ['score' => $pct / 100];
        })->filter(fn ($r) => $r['score'] >= self::FUZZY_THRESHOLD)->sortByDesc('score');

        if ($scored->isEmpty()) {
            return ['status' => 'none', 'artist' => null, 'candidates' => collect(), 'confidence' => 0.0];
        }
        $candidates = Artist::whereIn('id', $scored->pluck('artist_id')->unique())->get();

        return [
            'status' => $candidates->count() === 1 ? 'probable' : 'ambiguous',
            'artist' => $candidates->count() === 1 ? $candidates->first() : null,
            'candidates' => $candidates,
            'confidence' => round($scored->first()['score'], 3),
        ];
    }

    private function disambiguate(Collection $candidates, array $context): Collection
    {
        $c = $candidates;
        if (! empty($context['birth_year'])) {
            $c = $c->where('birth_year', $context['birth_year']);
        }
        if (! empty($context['based_in'])) {
            $c = $c->filter(fn ($a) => $a->based_in && Str::contains(Str::lower($a->based_in), Str::lower($context['based_in'])));
        }

        return $c->values();
    }

    private function index(): Collection
    {
        $names = Artist::select('id', 'display_name', 'sort_name')->get()
            ->flatMap(fn ($a) => [
                ['artist_id' => $a->id, 'key' => self::normalize($a->display_name)],
                ['artist_id' => $a->id, 'key' => self::normalize($a->sort_name)],
            ]);
        $aliases = ArtistAlias::select('artist_id', 'alias')->get()
            ->map(fn ($a) => ['artist_id' => $a->artist_id, 'key' => self::normalize($a->alias)]);

        return $names->concat($aliases)->unique(fn ($r) => $r['artist_id'].'|'.$r['key'])->values();
    }
}
