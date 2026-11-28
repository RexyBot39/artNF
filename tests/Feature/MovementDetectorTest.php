<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Services\MovementDetector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsFixtures;
use Tests\TestCase;

class MovementDetectorTest extends TestCase
{
    use BuildsFixtures, RefreshDatabase;

    private function claim($doc, $writer, string $term, string $stance = 'embraces', string $role = 'critic'): Claim
    {
        return $doc->claims()->create(['writer_id' => $writer?->id, 'speaker_role' => $role,
            'claim_text' => 'x', 'label_term' => $term, 'stance' => $stance, 'status' => 'accepted']);
    }

    public function test_three_writers_across_two_outlets_meets_threshold(): void
    {
        $a = $this->source();
        $b = $this->source();
        $this->claim($this->doc($a), $this->writer(), 'Wet Minimalism');
        $this->claim($this->doc($a), $this->writer(), 'wet minimalist');
        $this->claim($this->doc($b), $this->writer(), 'Wet minimalism', 'disputes');

        $c = (new MovementDetector)->candidates(now()->subDays(30), now())->first();
        $this->assertTrue($c['meets_threshold']);
        $this->assertSame(3, $c['independent_writers']);
        $this->assertSame(1, $c['stances']['disputes']);
    }

    public function test_one_outlet_or_artist_statements_do_not_meet_threshold(): void
    {
        $a = $this->source();
        $b = $this->source();
        $this->claim($this->doc($a), $this->writer(), 'Soft Brutalism');
        $this->claim($this->doc($a), $this->writer(), 'Soft Brutalism');
        $this->claim($this->doc($b), $this->writer(), 'Soft Brutalism', 'proposes', 'artist');

        $c = (new MovementDetector)->candidates(now()->subDays(30), now())->first();
        $this->assertFalse($c['meets_threshold']);
        $this->assertSame(['artist' => 1], $c['other_voices']);
    }

    public function test_syndicated_copy_by_same_writer_counts_once(): void
    {
        $a = $this->source();
        $b = $this->source();
        $w = $this->writer();
        $origin = $this->doc($a);
        $this->claim($origin, $w, 'Hydro-Formalism');
        $this->claim($this->doc($b, ['origin_document_id' => $origin->id]), $w, 'Hydro-Formalism');
        $this->claim($this->doc($b), $this->writer(), 'Hydro-Formalism');

        $c = (new MovementDetector)->candidates(now()->subDays(30), now())->first();
        $this->assertSame(2, $c['independent_writers']);
        $this->assertFalse($c['meets_threshold']);
    }

    public function test_oldest_reference_is_found_in_baseline(): void
    {
        $a = $this->source(['family' => 'regional']);
        $old = $this->doc($a, ['published_on' => now()->subYears(6)]);
        $this->claim($old, $this->writer(), 'Wet Minimalism');
        $this->claim($this->doc($this->source()), $this->writer(), 'Wet Minimalism');

        $c = (new MovementDetector)->candidates(now()->subDays(30), now())->first();
        $this->assertSame($old->id, $c['oldest_in_archive']->id);
        $this->assertSame(1, $c['baseline_claims']);
    }

    public function test_open_candidate_marks_disputes_as_counterexamples(): void
    {
        $a = $this->source();
        $b = $this->source();
        $this->claim($this->doc($a), $this->writer(), 'Wet Minimalism', 'proposes');
        $this->claim($this->doc($a), $this->writer(), 'Wet Minimalism');
        $this->claim($this->doc($b), $this->writer(), 'Wet Minimalism', 'rejects');

        $det = new MovementDetector;
        $m = $det->openCandidate($det->candidates(now()->subDays(30), now())->first());
        $this->assertSame('critic_proposed', $m->label_kind);
        $this->assertSame('candidate', $m->status);
        $this->assertSame(1, $m->claims()->wherePivot('is_counterexample', true)->count());
    }
}
