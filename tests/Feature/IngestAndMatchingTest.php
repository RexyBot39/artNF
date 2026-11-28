<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Services\ArtistMatcher;
use App\Services\IngestPipeline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Support\BuildsFixtures;
use Tests\TestCase;

class IngestAndMatchingTest extends TestCase
{
    use BuildsFixtures, RefreshDatabase;

    public function test_matches_alias_and_transliteration(): void
    {
        $artist = $this->artist(['display_name' => 'Zoë Halvorsen-Mbeki']);
        $artist->aliases()->create(['alias' => 'Зоя Хальворсен', 'kind' => 'transliteration', 'language' => 'ru']);
        $artist->aliases()->create(['alias' => 'Z. H. Mbeki', 'kind' => 'alias']);
        $m = app(ArtistMatcher::class);

        $this->assertSame($artist->id, $m->match('Zoe Halvorsen-Mbeki')['artist']->id);
        $this->assertSame($artist->id, $m->match('Z.H. Mbeki')['artist']->id);
        $this->assertSame($artist->id, $m->match('Зоя Хальворсен')['artist']?->id);
    }

    public function test_homonyms_are_ambiguous_unless_context_narrows(): void
    {
        $a = $this->artist(['display_name' => 'Maria Costa', 'birth_year' => 1952, 'based_in' => 'Lisbon']);
        $this->artist(['display_name' => 'Maria Costa', 'birth_year' => 1994, 'based_in' => 'São Paulo']);
        $m = app(ArtistMatcher::class);

        $this->assertSame('ambiguous', $m->match('Maria Costa')['status']);
        $this->assertSame($a->id, $m->match('Maria Costa', ['birth_year' => 1952])['artist']->id);
    }

    public function test_fuzzy_match_is_probable_not_confirmed(): void
    {
        $this->artist(['display_name' => 'Ingeborg Tallaksen']);
        $r = app(ArtistMatcher::class)->match('Ingeborg Talaksen');
        $this->assertSame('probable', $r['status']);
    }

    public function test_refuses_sources_without_agreed_terms(): void
    {
        $src = $this->source(['rights_status' => 'target']);
        $this->expectException(RuntimeException::class);
        app(IngestPipeline::class)->import($src, ['items' => []]);
    }

    public function test_drops_text_and_claims_without_processing_rights(): void
    {
        $artist = $this->artist(['display_name' => 'Ingeborg Tallaksen']);
        $src = $this->source(['may_process_text' => false, 'access_depth' => 'metadata']);
        $report = app(IngestPipeline::class)->import($src, [
            'issue' => ['label' => 'No. 1', 'period_start' => '2026-11-01', 'period_end' => '2026-11-30'],
            'items' => [[
                'title' => 'On Tallaksen', 'url' => 'https://example.test/a', 'author' => 'A. Critic',
                'article_type' => 'review', 'published_on' => '2026-11-20', 'text' => 'Full body...',
                'mentions' => [['name' => 'Ingeborg Tallaksen', 'prominence' => 'substantial']],
                'claims' => [['claim_text' => 'Proposes a new term', 'label_term' => 'Tidal Formalism']],
            ]],
        ]);
        $doc = Document::first();
        $this->assertSame(1, $report['text_dropped']);
        $this->assertSame('metadata', $doc->access_level);
        $this->assertSame(0, $doc->claims()->count());
        $this->assertSame(1, $doc->mentions()->count());
        $this->assertSame('limited_access', $src->issues()->first()->coverage_status);
        $this->assertNotNull($src->fresh()->last_successful_check_at);
    }

    public function test_syndicated_text_points_to_origin_and_url_duplicates_skip(): void
    {
        $a = $this->source();
        $b = $this->source();
        $item = ['title' => 'Gallery announces', 'url' => 'https://a.test/1', 'article_type' => 'press_release',
            'published_on' => '2026-11-20', 'text' => 'The gallery is pleased to announce representation.'];

        $pipe = app(IngestPipeline::class);
        $pipe->import($a, ['items' => [$item]]);
        $r = $pipe->import($b, ['items' => [['url' => 'https://b.test/9'] + $item]]);
        $r2 = $pipe->import($b, ['items' => [['url' => 'https://b.test/9'] + $item]]);

        $this->assertSame(1, $r['syndicated']);
        $this->assertSame(1, $r2['duplicates']);
        $this->assertSame(1, Document::original()->count());
        $this->assertSame(2, Document::count());
    }

    public function test_quiet_issue_is_distinguished_from_missed(): void
    {
        $src = $this->source();
        $pipe = app(IngestPipeline::class);
        $pipe->import($src, ['issue' => ['label' => 'Q', 'period_start' => '2026-10-01', 'period_end' => '2026-10-31'], 'items' => []]);
        $pipe->import($src, ['issue' => ['label' => 'M', 'period_start' => '2026-11-01', 'period_end' => '2026-11-30', 'expected_item_count' => 5],
            'items' => [['title' => 'Only one', 'article_type' => 'review', 'text' => 'x']]]);

        $this->assertSame('quiet', $src->issues()->where('label', 'Q')->first()->coverage_status);
        $this->assertSame('missed', $src->issues()->where('label', 'M')->first()->coverage_status);
    }
}
