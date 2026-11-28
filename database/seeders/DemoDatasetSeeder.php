<?php

namespace Database\Seeders;

use App\Enums\EventType;
use App\Models\Actor;
use App\Models\Artist;
use App\Models\AuctionSale;
use App\Models\Claim;
use App\Models\Document;
use App\Models\Lot;
use App\Models\Movement;
use App\Models\Source;
use App\Models\User;
use App\Models\WatchlistItem;
use App\Models\Work;
use App\Models\Writer;
use App\Services\LedgerService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * A FICTIONAL dataset for local development and the pilot walkthrough.
 * Every artist, collector, gallery, museum, auction house, outlet and writer
 * here is invented. No record describes a real person or transaction.
 */
class DemoDatasetSeeder extends Seeder
{
    private LedgerService $ledger;

    private User $editor;

    private array $docs = [];

    public function run(): void
    {
        if (Artist::where('display_name', 'Ingeborg Tallaksen')->exists()) {
            $this->command?->info('Demo dataset already loaded.');

            return;
        }
        $this->ledger = app(LedgerService::class);
        $this->editor = User::where('role', 'editor')->firstOrFail();
        $now = now();
        $d = fn (int $days) => $now->copy()->subDays($days);

        // ---- Sources (fictional, licensed for the demo) -------------------
        $src = [];
        $mk = function (string $key, array $a) use (&$src) {
            $src[$key] = Source::create($a + ['slug' => \Str::slug($a['name']), 'notes' => 'Fictional demo source.', 'rights_status' => 'licensed']);
        };
        $mk('meridian', ['name' => 'Meridian Review', 'family' => 'criticism', 'territory' => 'US', 'language' => 'en', 'frequency' => 'monthly',
            'archive_from' => '2012-01-01', 'access_depth' => 'full_text', 'may_process_text' => true, 'may_archive' => true, 'may_display_excerpt' => true,
            'ingest_method' => 'issue_import', 'has_known_toc' => true, 'expected_lag_hours' => 48, 'last_successful_check_at' => $d(0)->subHours(3),
            'rights_notes' => 'Demo licence: text processing and short excerpts; no images.']);
        $mk('kunstblatt', ['name' => 'Kunstblatt Nord', 'family' => 'criticism', 'territory' => 'DE', 'language' => 'de', 'frequency' => 'quarterly',
            'archive_from' => '2015-01-01', 'access_depth' => 'full_text', 'may_process_text' => true, 'may_display_excerpt' => true,
            'ingest_method' => 'issue_import', 'has_known_toc' => true, 'last_successful_check_at' => $d(6)]);
        $mk('ledger', ['name' => 'The Trade Ledger', 'family' => 'trade', 'territory' => 'UK', 'language' => 'en', 'frequency' => 'continuous',
            'archive_from' => '2018-01-01', 'access_depth' => 'abstract', 'may_process_text' => true, 'may_display_excerpt' => false,
            'ingest_method' => 'feed', 'check_interval_minutes' => 30, 'expected_lag_hours' => 1, 'last_successful_check_at' => $now->copy()->subMinutes(20),
            'rights_notes' => 'Demo licence: processing allowed, no excerpt display.']);
        $mk('plinth', ['name' => 'Plinth & Plan', 'family' => 'architecture', 'territory' => 'IT', 'language' => 'it', 'frequency' => 'continuous',
            'access_depth' => 'metadata', 'ingest_method' => 'feed', 'check_interval_minutes' => 60, 'last_successful_check_at' => $now->copy()->subHours(5),
            'rights_notes' => 'Metadata only. Editor summaries, no extraction.']);
        $mk('harbour', ['name' => 'Harbour Daily — Arts', 'family' => 'general_press', 'territory' => 'AU', 'language' => 'en', 'frequency' => 'daily',
            'access_depth' => 'abstract', 'may_process_text' => true, 'ingest_method' => 'feed', 'check_interval_minutes' => 60, 'last_successful_check_at' => $now->copy()->subMinutes(50)]);
        $mk('signal', ['name' => 'Sinal do Sul', 'family' => 'regional', 'territory' => 'BR', 'language' => 'pt', 'frequency' => 'irregular',
            'archive_from' => '2009-01-01', 'access_depth' => 'full_text', 'may_process_text' => true, 'may_display_excerpt' => true,
            'ingest_method' => 'manual', 'nominated_by' => 'Regional curator panel', 'last_successful_check_at' => $d(12)]);
        $mk('halden', ['name' => 'Halden Museum — Accessions', 'family' => 'institutional', 'territory' => 'NO', 'language' => 'en', 'frequency' => 'irregular',
            'access_depth' => 'full_text', 'may_process_text' => true, 'may_display_excerpt' => true, 'may_archive' => true, 'ingest_method' => 'manual', 'last_successful_check_at' => $d(2)]);
        $mk('lots', ['name' => 'Demo Auction Data Feed', 'family' => 'sales', 'territory' => 'Global', 'language' => 'en', 'frequency' => 'continuous',
            'access_depth' => 'full_text', 'may_process_text' => true, 'ingest_method' => 'licensed_import', 'check_interval_minutes' => 1440, 'last_successful_check_at' => $d(1)]);
        $mk('nordlys_site', ['name' => 'Galerie Nordlys — press page', 'family' => 'sales', 'territory' => 'NO', 'language' => 'en', 'frequency' => 'irregular',
            'access_depth' => 'full_text', 'may_process_text' => true, 'may_display_excerpt' => true, 'ingest_method' => 'manual', 'rights_notes' => 'Opt-in gallery submission.']);

        // Meridian monthly issues: one quiet, one missed.
        $issues = [];
        foreach ([0, 1, 2, 3] as $i) {
            $start = $now->copy()->startOfMonth()->subMonths($i);
            $issues[$i] = $src['meridian']->issues()->create([
                'label' => $start->format('F Y'), 'period_start' => $start, 'period_end' => $start->copy()->endOfMonth(),
                'coverage_status' => [0 => 'complete', 1 => 'complete', 2 => 'quiet', 3 => 'missed'][$i],
                'expected_item_count' => [0 => null, 1 => null, 2 => 0, 3 => 9][$i],
                'coverage_notes' => $i === 3 ? 'Print-only supplement not yet imported.' : null,
            ]);
        }
        $kbIssue = $src['kunstblatt']->issues()->create(['label' => 'Heft '.$now->format('y').'/'.ceil($now->month / 3),
            'period_start' => $now->copy()->firstOfQuarter(), 'period_end' => $now->copy()->lastOfQuarter(), 'coverage_status' => 'complete']);

        // ---- Artists ------------------------------------------------------
        $A = [];
        $art = function (string $key, array $a) use (&$A) {
            $A[$key] = Artist::create($a);
        };
        $art('tallaksen', ['display_name' => 'Ingeborg Tallaksen', 'sort_name' => 'Tallaksen, Ingeborg', 'birth_year' => 1991, 'based_in' => 'Bergen', 'region' => 'Nordic',
            'career_stage' => 'emerging', 'mediums' => ['painting'],
            'introduction' => 'Tallaksen paints large, thinly stained canvases from tidal photographs taken along the Hordaland coast, letting pigment pool and dry in layers that record each session’s humidity. Critics have read the work alternately as a return to colour-field process and as an ecological document; she resists both readings.']);
        $art('okonjo', ['display_name' => 'Amara Okonjo-Reyes', 'sort_name' => 'Okonjo-Reyes, Amara', 'birth_year' => 1987, 'based_in' => 'Lagos and Mexico City', 'region' => 'West Africa',
            'career_stage' => 'mid_career', 'mediums' => ['textile', 'installation'],
            'introduction' => 'Okonjo-Reyes weaves room-scale hangings from aso-oke strip cloth and backstrap-loomed cotton, staging them as partitions that re-route visitors through a gallery.']);
        $art('wierzbicki', ['display_name' => 'Tomasz Wierzbicki', 'sort_name' => 'Wierzbicki, Tomasz', 'birth_year' => 1941, 'based_in' => 'Łódź', 'region' => 'Central Europe',
            'career_stage' => 'late_career', 'mediums' => ['sculpture'],
            'introduction' => 'A sculptor of cast-concrete reliefs whose 1970s work circulated mainly through regional exhibitions before a long period without critical attention.']);
        $art('lin', ['display_name' => 'Lin Qiaowei', 'sort_name' => 'Lin Qiaowei', 'birth_year' => 1994, 'based_in' => 'Taipei', 'region' => 'East Asia', 'career_stage' => 'emerging', 'mediums' => ['video']]);
        $A['lin']->aliases()->createMany([
            ['alias' => '林巧薇', 'kind' => 'alias', 'language' => 'zh', 'script' => 'Hant'],
            ['alias' => 'Qiaowei Lin', 'kind' => 'alias', 'language' => 'en'],
            ['alias' => 'Lin Chiao-wei', 'kind' => 'transliteration', 'language' => 'zh', 'script' => 'Wade-Giles'],
        ]);
        $art('costa_lis', ['display_name' => 'Maria Costa', 'sort_name' => 'Costa, Maria (b. 1952)', 'birth_year' => 1952, 'based_in' => 'Lisbon', 'region' => 'Southern Europe', 'career_stage' => 'late_career', 'mediums' => ['works_on_paper']]);
        $art('costa_sp', ['display_name' => 'Maria Costa', 'sort_name' => 'Costa, Maria (b. 1994)', 'birth_year' => 1994, 'based_in' => 'São Paulo', 'region' => 'South America', 'career_stage' => 'emerging', 'mediums' => ['painting']]);
        $art('vence', ['display_name' => 'Dario Vence', 'sort_name' => 'Vence, Dario', 'birth_year' => 1979, 'based_in' => 'Milan', 'region' => 'Southern Europe', 'career_stage' => 'established', 'mediums' => ['photography'],
            'introduction' => 'Vence photographs unfinished civic buildings at night, printed at architectural scale in small editions.']);
        $art('haddad', ['display_name' => 'Noor Haddad', 'sort_name' => 'Haddad, Noor', 'birth_year' => 1990, 'based_in' => 'Beirut and Berlin', 'region' => 'Middle East', 'career_stage' => 'emerging', 'mediums' => ['painting']]);
        $art('alapai', ['display_name' => 'Keoni Alapaʻi', 'sort_name' => 'Alapaʻi, Keoni', 'birth_year' => 1985, 'based_in' => 'Honolulu', 'region' => 'Pacific', 'career_stage' => 'mid_career', 'mediums' => ['sculpture']]);
        $A['alapai']->aliases()->create(['alias' => 'Keoni Alapai', 'kind' => 'misspelling']);
        $art('ambrose', ['display_name' => 'Ruth Ambrose-Kell', 'sort_name' => 'Ambrose-Kell, Ruth', 'birth_year' => 1948, 'based_in' => 'Leeds', 'region' => 'UK', 'career_stage' => 'late_career', 'mediums' => ['works_on_paper']]);
        $art('salt', ['display_name' => 'Salt Archive Collective', 'sort_name' => 'Salt Archive Collective', 'is_collective' => true, 'based_in' => 'Durban', 'region' => 'Southern Africa', 'career_stage' => 'mid_career', 'mediums' => ['installation']]);
        $art('mkhize', ['display_name' => 'Sipho Mkhize', 'sort_name' => 'Mkhize, Sipho', 'birth_year' => 1983, 'based_in' => 'Durban', 'region' => 'Southern Africa', 'career_stage' => 'mid_career', 'mediums' => ['installation']]);
        $art('pillay', ['display_name' => 'Anjali Pillay', 'sort_name' => 'Pillay, Anjali', 'birth_year' => 1986, 'based_in' => 'Durban', 'region' => 'Southern Africa', 'career_stage' => 'mid_career', 'mediums' => ['installation']]);
        $A['salt']->members()->attach([$A['mkhize']->id => ['from_year' => 2014], $A['pillay']->id => ['from_year' => 2014]]);

        // ---- Works --------------------------------------------------------
        $W = [];
        $work = function (string $key, string $artist, array $a) use (&$W, $A) {
            $W[$key] = Work::create($a + ['artist_id' => $A[$artist]->id]);
        };
        $work('tal1', 'tallaksen', ['title' => 'Spring Tide, Hjeltefjord', 'year_start' => 2024, 'creation_date_text' => '2024', 'medium' => 'Acrylic stain on unprimed linen', 'medium_category' => 'painting', 'height_cm' => 210, 'width_cm' => 180]);
        $work('tal2', 'tallaksen', ['title' => 'Neap (grey)', 'year_start' => 2025, 'creation_date_text' => '2025', 'medium' => 'Acrylic stain on linen', 'medium_category' => 'painting', 'height_cm' => 150, 'width_cm' => 130]);
        $work('tal3', 'tallaksen', ['title' => 'Slack Water III', 'year_start' => 2023, 'creation_date_text' => '2023', 'medium' => 'Acrylic on linen', 'medium_category' => 'painting', 'height_cm' => 120, 'width_cm' => 100]);
        $work('oko1', 'okonjo', ['title' => 'Corridor for Two Weavers', 'year_start' => 2022, 'creation_date_text' => '2022', 'medium' => 'Aso-oke strip cloth, cotton, steel', 'medium_category' => 'textile', 'height_cm' => 320, 'width_cm' => 900]);
        $work('oko2', 'okonjo', ['title' => 'Partition (indigo)', 'year_start' => 2025, 'creation_date_text' => '2025', 'medium' => 'Backstrap-loomed cotton', 'medium_category' => 'textile', 'height_cm' => 280, 'width_cm' => 240]);
        $work('wie1', 'wierzbicki', ['title' => 'Relief for a Bus Station', 'year_start' => 1974, 'creation_date_text' => '1974', 'medium' => 'Cast concrete', 'medium_category' => 'sculpture', 'height_cm' => 140, 'width_cm' => 220, 'depth_cm' => 18]);
        $work('wie2', 'wierzbicki', ['title' => 'Study for a Relief', 'year_start' => 1972, 'creation_date_text' => 'c. 1972', 'medium' => 'Plaster', 'medium_category' => 'sculpture', 'height_cm' => 40, 'width_cm' => 60, 'depth_cm' => 8]);
        $work('lin1', 'lin', ['title' => 'Typhoon Shelter (rehearsal)', 'year_start' => 2025, 'creation_date_text' => '2025', 'medium' => 'Single-channel video, 14 min', 'medium_category' => 'video', 'edition_type' => 'edition', 'edition_size' => 5]);
        $work('ven_ed', 'vence', ['title' => 'Palazzo dei Congressi, 3 a.m.', 'year_start' => 2011, 'creation_date_text' => '2011', 'medium' => 'Archival pigment print', 'medium_category' => 'photography', 'height_cm' => 180, 'width_cm' => 240, 'edition_type' => 'edition', 'edition_size' => 5]);
        foreach ([1, 2, 3] as $n) {
            $work("ven_imp{$n}", 'vence', ['title' => 'Palazzo dei Congressi, 3 a.m.', 'year_start' => 2011, 'creation_date_text' => '2011', 'medium' => 'Archival pigment print', 'medium_category' => 'photography',
                'height_cm' => 180, 'width_cm' => 240, 'edition_type' => 'impression', 'edition_number' => (string) $n, 'edition_size' => 5, 'edition_parent_id' => $W['ven_ed']->id]);
        }
        $work('ven_u1', 'vence', ['title' => 'Stazione (unfinished), Reggio', 'year_start' => 2014, 'creation_date_text' => '2014', 'medium' => 'Archival pigment print, unique', 'medium_category' => 'photography', 'height_cm' => 170, 'width_cm' => 220]);
        $work('ven_u2', 'vence', ['title' => 'Biblioteca Civica, scaffold', 'year_start' => 2016, 'creation_date_text' => '2016', 'medium' => 'Archival pigment print, unique', 'medium_category' => 'photography', 'height_cm' => 160, 'width_cm' => 210]);
        $work('ven_u3', 'vence', ['title' => 'Ospedale Nuovo', 'year_start' => 2018, 'creation_date_text' => '2018', 'medium' => 'Archival pigment print, unique', 'medium_category' => 'photography', 'height_cm' => 175, 'width_cm' => 230]);
        $work('had1', 'haddad', ['title' => 'Low Water, Corniche', 'year_start' => 2025, 'creation_date_text' => '2025', 'medium' => 'Oil on canvas', 'medium_category' => 'painting', 'height_cm' => 160, 'width_cm' => 140]);
        $work('ala1', 'alapai', ['title' => 'Kapa Column', 'year_start' => 2024, 'creation_date_text' => '2024', 'medium' => 'Basalt, kapa', 'medium_category' => 'sculpture', 'height_cm' => 240, 'width_cm' => 60, 'depth_cm' => 60]);
        $work('amb1', 'ambrose', ['title' => 'Mill Ledger, sheet 14', 'year_start' => 1983, 'creation_date_text' => '1983', 'medium' => 'Graphite and ink on ledger paper', 'medium_category' => 'works_on_paper', 'height_cm' => 42, 'width_cm' => 30]);

        // ---- Actors -------------------------------------------------------
        $X = [];
        $actor = function (string $key, array $a) use (&$X) {
            $X[$key] = Actor::create($a);
        };
        $actor('marsh', ['name' => 'Helena Marsh-Duval', 'kind' => 'individual', 'based_in' => 'Geneva', 'region' => 'Europe', 'in_cohort' => true,
            'followed_because' => 'Frequent lender to Nordic institutions; discloses purchases in interviews.', 'cohort_source' => 'Demo cohort']);
        $actor('marsh_f', ['name' => 'Marsh-Duval Foundation', 'kind' => 'foundation', 'based_in' => 'Geneva', 'in_cohort' => true, 'related_actor_id' => null,
            'followed_because' => 'Publishes a collection catalogue; gifts to museums.', 'cohort_source' => 'Demo cohort']);
        $X['marsh_f']->update(['related_actor_id' => $X['marsh']->id, 'relationship_to_related' => 'founded by']);
        $actor('arakawa', ['name' => 'Kenji Arakawa', 'kind' => 'individual', 'based_in' => 'Osaka', 'region' => 'East Asia', 'in_cohort' => true,
            'followed_because' => 'Buys early video and textile work; named in gallery reports.', 'cohort_source' => 'User nomination']);
        $actor('okafor', ['name' => 'Okafor Family Collection', 'kind' => 'family_collection', 'based_in' => 'Lagos', 'region' => 'West Africa', 'in_cohort' => true,
            'followed_because' => 'Regional collection with early holdings of West African textile practices.', 'cohort_source' => 'Regional curator nomination']);
        $actor('sigrid', ['name' => 'Sigrid Nordlys', 'kind' => 'individual', 'based_in' => 'Oslo', 'in_cohort' => true, 'followed_because' => 'Gallery principal; also collects privately.', 'cohort_source' => 'Demo cohort']);
        $actor('nordlys', ['name' => 'Galerie Nordlys', 'kind' => 'gallery', 'based_in' => 'Oslo', 'related_actor_id' => $X['sigrid']->id, 'relationship_to_related' => 'directed by']);
        $actor('sigrid_c', ['name' => 'Sigrid Nordlys — personal collection', 'kind' => 'dealer_collection', 'based_in' => 'Oslo', 'related_actor_id' => $X['sigrid']->id, 'relationship_to_related' => 'personal collection of']);
        $actor('ochre', ['name' => 'Ochre & Field', 'kind' => 'gallery', 'based_in' => 'London']);
        $actor('halden', ['name' => 'Halden Museum of Contemporary Art', 'kind' => 'museum', 'based_in' => 'Halden']);
        $actor('larch', ['name' => 'Larchmont & Rowe', 'kind' => 'auction_house', 'based_in' => 'New York']);
        $actor('haver', ['name' => 'Haverford Auctions', 'kind' => 'auction_house', 'based_in' => 'London']);
        $actor('lusi', ['name' => 'Casa Lusitana Leilões', 'kind' => 'auction_house', 'based_in' => 'Porto']);
        $actor('fair', ['name' => 'Northlight Art Fair', 'kind' => 'fair', 'based_in' => 'Copenhagen']);

        // ---- Writers ------------------------------------------------------
        $P = [];
        foreach ([
            'sandoval' => ['Priya Sandoval', 'critic', 'New York'], 'brekke' => ['Jonas Brekke', 'critic', 'Oslo'],
            'nwosu' => ['Adaeze Nwosu', 'critic', 'Lagos'], 'ferreyra' => ['Lucía Ferreyra', 'critic', 'São Paulo'],
            'albers' => ['Henrik Albers', 'critic', 'Hamburg'], 'kell' => ['Mara Kell', 'journalist', 'London'],
            'grant' => ['Theo Grant', 'curator', 'Halden'], 'okoro' => ['Chidi Okoro', 'critic', 'Accra'],
            'moreau' => ['Élise Moreau', 'journalist', 'Sydney'],
        ] as $k => [$name, $role, $based]) {
            $P[$k] = Writer::create(['name' => $name, 'primary_role' => $role, 'based_in' => $based]);
        }
        $P['haddad_w'] = Writer::create(['name' => 'Noor Haddad', 'primary_role' => 'artist', 'artist_id' => $A['haddad']->id, 'based_in' => 'Berlin']);

        // ---- Documents ----------------------------------------------------
        $doc = function (string $key, string $source, array $a, array $mentions = [], array $claims = []) use (&$src, &$A, $P) {
            $a['first_seen_at'] ??= Carbon::parse($a['published_on'])->addDay();
            $a['access_level'] ??= $src[$source]->may_process_text ? ($src[$source]->access_depth === 'full_text' ? 'full_text' : 'abstract') : 'metadata';
            $a['language'] ??= $src[$source]->language;
            if (isset($a['writer'])) {
                $a['writer_id'] = $P[$a['writer']]->id;
                unset($a['writer']);
            }
            $document = Document::create($a + ['source_id' => $src[$source]->id]);
            foreach ($mentions as $artistKey => $prominence) {
                [$prom, $status] = is_array($prominence) ? $prominence : [$prominence, 'auto'];
                $document->mentions()->create(['artist_id' => $A[$artistKey]->id, 'prominence' => $prom, 'match_status' => $status]);
            }
            foreach ($claims as $c) {
                $artists = $c['artists'] ?? array_keys($mentions);
                unset($c['artists']);
                $claim = $document->claims()->create($c + ['writer_id' => $document->writer_id, 'status' => 'accepted', 'extracted_by' => 'human']);
                $claim->artists()->attach(array_map(fn ($k) => $A[$k]->id, $artists));
            }
            $this->docs[$key] = $document;

            return $document;
        };

        // Antecedent in regional writing (2019, Portuguese).
        $doc('signal_2019', 'signal', ['title' => 'A pintura que espera a maré', 'article_type' => 'essay', 'writer' => 'ferreyra', 'published_on' => '2019-05-14',
            'central_argument' => 'São Paulo painters working from tide tables treat time, not image, as the subject — a “formalism of the tides”.'],
            ['costa_sp' => 'substantial'],
            [['claim_text' => 'Describes a “formalism of the tides” among São Paulo painters working from tide tables.', 'label_term' => 'Tidal Formalism', 'stance' => 'proposes',
                'original_language' => 'pt', 'original_text' => 'Chamo isso de formalismo das marés: o tempo, e não a imagem, é o assunto.', 'translation' => 'I call this a formalism of the tides: time, not image, is the subject.',
                'places' => ['São Paulo'], 'historical_comparisons' => ['Color Field painting']]]);

        // Tallaksen: early local record.
        $doc('tal_local_2021', 'harbour', ['title' => 'Bergen painter shows at artist-run space', 'article_type' => 'news', 'writer' => 'moreau', 'published_on' => '2021-09-02'], ['tallaksen' => 'passing']);

        // Current month Meridian issue.
        $doc('mer_tal', 'meridian', ['title' => 'Stain, Weather, Time: Ingeborg Tallaksen', 'article_type' => 'review', 'is_cover' => true, 'writer' => 'sandoval',
            'published_on' => $d(9), 'first_seen_at' => $d(0)->subHours(6), 'source_issue_id' => $issues[0]->id, 'url' => 'https://example.org/meridian/tallaksen',
            'central_argument' => 'Tallaksen’s stains register the conditions of their making; Sandoval proposes “tidal formalism” for painting that takes duration as its subject.',
            'campaign_actor_id' => null],
            ['tallaksen' => 'cover', 'haddad' => 'passing'],
            [['claim_text' => 'Proposes “tidal formalism” for painting that records the duration and conditions of its making.', 'label_term' => 'Tidal Formalism', 'stance' => 'proposes',
                'excerpt' => 'Call it tidal formalism: the picture is a gauge, not a window.', 'places' => ['Bergen'], 'historical_comparisons' => ['Helen Frankenthaler’s soak-stain', 'Color Field painting'], 'artists' => ['tallaksen']],
                ['claim_text' => 'Argues Tallaksen’s grey canvases refuse the ecological reading promoted in her gallery’s press materials.', 'stance' => 'disputes', 'artists' => ['tallaksen']]]);
        $doc('mer_haddad', 'meridian', ['title' => 'Noor Haddad’s Low Water', 'article_type' => 'review', 'writer' => 'okoro', 'published_on' => $d(12), 'first_seen_at' => $d(0)->subHours(5),
            'source_issue_id' => $issues[0]->id, 'central_argument' => 'Haddad’s Corniche paintings belong to a wider turn toward tidal time, whether or not she accepts the label.'],
            ['haddad' => 'substantial'],
            [['claim_text' => 'Groups Haddad with painters of “tidal formalism”.', 'label_term' => 'Tidal Formalism', 'stance' => 'embraces', 'places' => ['Beirut']]]);
        $doc('mer_lin', 'meridian', ['title' => 'Rehearsing the Storm: Lin Qiaowei', 'article_type' => 'interview', 'writer' => 'sandoval', 'published_on' => $d(14), 'first_seen_at' => $d(0)->subHours(4),
            'source_issue_id' => $issues[0]->id, 'central_argument' => 'Lin on staging typhoon drills as choreography.'], ['lin' => 'interview_subject']);
        $doc('mer_prev1', 'meridian', ['title' => 'Concrete Memory: Wierzbicki Returns', 'article_type' => 'review', 'writer' => 'brekke', 'published_on' => $d(40), 'source_issue_id' => $issues[1]->id,
            'central_argument' => 'A survey restores Wierzbicki’s civic reliefs to the history of 1970s Polish sculpture.'], ['wierzbicki' => 'substantial'],
            [['claim_text' => 'Places Wierzbicki’s reliefs alongside Brutalist civic architecture rather than gallery sculpture.', 'stance' => 'neutral', 'historical_comparisons' => ['Brutalism']]]);
        $doc('mer_prev2', 'meridian', ['title' => 'Weavers of Rooms', 'article_type' => 'essay', 'writer' => 'nwosu', 'published_on' => $d(45), 'source_issue_id' => $issues[1]->id,
            'central_argument' => 'Textile installation is redefining the gallery as a corridor.'], ['okonjo' => 'substantial', 'salt' => 'passing']);

        // Kunstblatt (German) — disputes the label.
        $doc('kb_tal', 'kunstblatt', ['title' => 'Gegen den Gezeitenformalismus', 'article_type' => 'criticism', 'writer' => 'albers', 'published_on' => $d(20), 'first_seen_at' => $d(3),
            'source_issue_id' => $kbIssue->id, 'central_argument' => 'Albers argues “tidal formalism” repackages Color Field painting for an ecological market.'],
            ['tallaksen' => 'substantial', 'haddad' => 'passing'],
            [['claim_text' => 'Rejects “tidal formalism” as a market label recycling Color Field painting.', 'label_term' => 'Tidal Formalism', 'stance' => 'rejects',
                'original_language' => 'de', 'original_text' => 'Der Gezeitenformalismus ist Farbfeldmalerei mit Umweltetikett.', 'translation' => 'Tidal formalism is Color Field painting with an environmental label.',
                'historical_comparisons' => ['Color Field painting'], 'artists' => ['tallaksen', 'haddad']]]);
        // Brekke in Harbour — embraces.
        $doc('harb_tal', 'harbour', ['title' => 'Why painters are watching the tide', 'article_type' => 'feature', 'writer' => 'brekke', 'published_on' => $d(18), 'first_seen_at' => $d(17)],
            ['tallaksen' => 'substantial', 'costa_sp' => 'passing'],
            [['claim_text' => 'Adopts “tidal formalism” for a loose group of painters in Bergen, Beirut and São Paulo.', 'label_term' => 'Tidal Formalism', 'stance' => 'embraces',
                'places' => ['Bergen', 'Beirut', 'São Paulo'], 'artists' => ['tallaksen', 'haddad', 'costa_sp']]]);
        // Artist's own statement rejecting the grouping.
        $doc('haddad_stmt', 'nordlys_site', ['title' => 'Noor Haddad: a note on labels', 'article_type' => 'press_release', 'writer' => 'haddad_w', 'published_on' => $d(10), 'first_seen_at' => $d(0)->subHours(2),
            'central_argument' => 'Haddad declines the “tidal formalism” grouping.'], ['haddad' => 'substantial'],
            [['claim_text' => 'The artist says her paintings concern the Corniche as a public space, not tidal process, and rejects the grouping.', 'label_term' => 'Tidal Formalism', 'stance' => 'rejects', 'speaker_role' => 'artist']]);

        // Gallery campaign for Tallaksen: press release syndicated.
        $pr = $doc('pr_tal', 'nordlys_site', ['title' => 'Galerie Nordlys now represents Ingeborg Tallaksen', 'article_type' => 'press_release', 'published_on' => $d(25), 'first_seen_at' => $d(24),
            'campaign_actor_id' => $X['nordlys']->id], ['tallaksen' => 'substantial']);
        foreach (['ledger', 'harbour'] as $i => $s) {
            $doc("pr_tal_copy{$i}", $s, ['title' => 'Galerie Nordlys now represents Ingeborg Tallaksen', 'article_type' => 'press_release', 'published_on' => $d(24), 'first_seen_at' => $d(23),
                'origin_document_id' => $pr->id, 'campaign_actor_id' => $X['nordlys']->id], ['tallaksen' => 'substantial']);
        }
        $doc('ledger_tal', 'ledger', ['title' => 'Nordlys signs Bergen painter ahead of Northlight', 'article_type' => 'news', 'writer' => 'kell', 'published_on' => $d(23), 'first_seen_at' => $d(22),
            'campaign_actor_id' => $X['nordlys']->id], ['tallaksen' => 'substantial']);

        // Trade reporting today.
        $doc('ledger_fair', 'ledger', ['title' => 'Northlight: strong first day for Nordic painting', 'article_type' => 'fair_report', 'writer' => 'kell', 'published_on' => $d(2), 'first_seen_at' => $d(0)->subHours(7),
            'central_argument' => 'A Tallaksen canvas sold to “a European collection” in the €40,000–60,000 range; Okonjo-Reyes offered at $85,000.'],
            ['tallaksen' => 'substantial', 'okonjo' => 'passing']);
        $doc('ledger_marsh', 'ledger', ['title' => 'Helena Marsh-Duval on buying slowly', 'article_type' => 'interview', 'writer' => 'kell', 'published_on' => $d(3), 'first_seen_at' => $d(0)->subHours(8),
            'central_argument' => 'The collector says she bought a Tallaksen this spring and is lending to Halden.'], ['tallaksen' => 'passing', 'wierzbicki' => 'passing']);
        $doc('ledger_arakawa_int', 'ledger', ['title' => 'Kenji Arakawa: textiles and patience', 'article_type' => 'interview', 'writer' => 'kell', 'published_on' => '2024-02-11'],
            ['okonjo' => 'passing']);
        $doc('nordlys_report', 'nordlys_site', ['title' => 'Galerie Nordlys: placements, spring', 'article_type' => 'market_report', 'published_on' => $d(60)],
            ['haddad' => 'passing', 'okonjo' => 'passing']);
        $doc('ochre_report', 'ledger', ['title' => 'Ochre & Field confirms Okonjo-Reyes placement', 'article_type' => 'news', 'writer' => 'kell', 'published_on' => '2023-09-20'], ['okonjo' => 'passing']);
        $doc('ledger_lin_buy', 'ledger', ['title' => 'Arakawa adds Taipei video artist', 'article_type' => 'news', 'writer' => 'kell', 'published_on' => $d(1), 'first_seen_at' => $d(0)->subHours(1)],
            ['lin' => 'passing']);
        $doc('ledger_agent', 'ledger', ['title' => 'Who was bidding at Larchmont?', 'article_type' => 'market_report', 'writer' => 'kell', 'published_on' => $d(70)], ['vence' => 'passing']);

        // Architecture: collector interior (metadata-only source).
        $doc('plinth_okafor', 'plinth', ['title' => 'Una casa a Ikoyi', 'article_type' => 'feature', 'published_on' => $d(4), 'first_seen_at' => $d(0)->subHours(9), 'language' => 'it',
            'summary' => 'Editor summary: a residence feature shows a large woven partition, apparently by Okonjo-Reyes, in the Okafor family home. Styling credits suggest some works were brought in for the shoot.'],
            ['okonjo' => ['passing', 'ambiguous']]);
        $doc('plinth_halden', 'plinth', ['title' => 'Halden: il nuovo padiglione', 'article_type' => 'feature', 'published_on' => $d(1), 'first_seen_at' => $d(0)->subHours(3), 'language' => 'it',
            'summary' => 'Editor summary: the museum’s new pavilion includes a commissioned basalt column by Keoni Alapaʻi.'], ['alapai' => 'substantial']);

        // Institutional records.
        $doc('halden_acc', 'halden', ['title' => 'Accession: Lin Qiaowei, Typhoon Shelter (rehearsal)', 'article_type' => 'accession_record', 'writer' => 'grant', 'published_on' => $d(5), 'first_seen_at' => $d(0)->subHours(10)], ['lin' => 'substantial']);
        $doc('halden_gift', 'halden', ['title' => 'Gift: Tomasz Wierzbicki, Relief for a Bus Station', 'article_type' => 'accession_record', 'published_on' => $d(35)], ['wierzbicki' => 'substantial']);
        $doc('halden_loan', 'halden', ['title' => 'Exhibition checklist: Weavers of Rooms', 'article_type' => 'catalogue', 'writer' => 'grant', 'published_on' => $d(50)], ['okonjo' => 'substantial']);
        $doc('halden_haddad', 'halden', ['title' => 'Announcement: Noor Haddad solo exhibition', 'article_type' => 'news', 'published_on' => $d(6), 'first_seen_at' => $d(0)->subHours(2)], ['haddad' => 'substantial']);
        $doc('mdf_catalogue', 'halden', ['title' => 'Marsh-Duval Foundation collection catalogue (2025)', 'article_type' => 'catalogue', 'published_on' => '2025-03-01'], ['vence' => 'passing', 'wierzbicki' => 'passing']);

        // Wierzbicki early record, then a long gap.
        $doc('signal_wie_2008', 'signal', ['title' => 'Relevos de concreto, Łódź 1975', 'article_type' => 'essay', 'writer' => 'ferreyra', 'published_on' => '2010-06-01', 'language' => 'pt'], ['wierzbicki' => 'substantial']);

        // Maria Costa homonym ambiguity.
        $doc('signal_costa', 'signal', ['title' => 'Maria Costa: desenhos 1975–1990', 'article_type' => 'review', 'writer' => 'ferreyra', 'published_on' => $d(30)], ['costa_lis' => ['substantial', 'ambiguous']]);

        // Salt Archive Collective, Ruth Ambrose-Kell.
        $doc('harb_salt', 'harbour', ['title' => 'Salt Archive Collective opens Durban harbour project', 'article_type' => 'review', 'writer' => 'okoro', 'published_on' => $d(8), 'first_seen_at' => $d(0)->subHours(11)], ['salt' => 'substantial', 'mkhize' => 'passing', 'pillay' => 'passing']);
        $doc('amb_old', 'meridian', ['title' => 'Ledger drawings at the Leeds Mill', 'article_type' => 'review', 'writer' => 'brekke', 'published_on' => '2012-04-01'], ['ambrose' => 'substantial']);
        $doc('amb_new', 'harbour', ['title' => 'Ruth Ambrose-Kell, overdue', 'article_type' => 'profile', 'writer' => 'moreau', 'published_on' => $d(15), 'first_seen_at' => $d(14)], ['ambrose' => 'substantial']);
        $doc('amb_sale', 'ledger', ['title' => 'Okafor collection buys Leeds drawings', 'article_type' => 'news', 'writer' => 'kell', 'published_on' => $d(16)], ['ambrose' => 'passing']);

        // Second label below threshold.
        foreach (['sandoval' => 'mer_lin', 'okoro' => 'harb_salt'] as $w => $k) {
            $this->docs[$k]->claims()->create(['writer_id' => $P[$w]->id, 'speaker_role' => 'critic', 'claim_text' => 'Reads the work as part of a “new civic choreography”.',
                'label_term' => 'New Civic Choreography', 'stance' => 'proposes', 'status' => 'in_review', 'extracted_by' => 'model', 'extractor_version' => 'pilot-0.1']);
        }

        // ---- Ledger events -----------------------------------------------
        $ev = function (array $attrs, array $who, array $evidence, bool $accept = true) use ($A, $W, $X) {
            $attrs['artist_id'] = $A[$attrs['artist']]->id;
            if (isset($attrs['work'])) {
                $attrs['work_id'] = $W[$attrs['work']]->id;
            }
            unset($attrs['artist'], $attrs['work']);
            $participants = array_map(fn ($p) => ['actor_id' => isset($p[0]) && $p[0] ? $X[$p[0]]->id : null, 'role' => $p[1], 'anonymous_description' => $p[2] ?? null], $who);
            $ev = array_map(fn ($e) => ['document_id' => $this->docs[$e[0]]->id, 'evidence_kind' => $e[1], 'excerpt' => $e[2] ?? null, 'is_independent_confirmation' => $e[3] ?? false, 'relation' => $e[4] ?? 'supports'], $evidence);
            $event = $this->ledger->record($attrs, $participants, $ev);

            return $accept ? $this->ledger->accept($event, $this->editor) : $event;
        };

        $ev(['event_type' => EventType::SelfReportedPurchase, 'artist' => 'tallaksen', 'work' => 'tal3', 'event_date_start' => $now->copy()->subMonths(7)->startOfMonth(), 'date_precision' => 'month',
            'announced_on' => $d(3), 'first_seen_at' => $d(0)->subHours(8), 'price_basis' => 'undisclosed'],
            [['marsh', 'buyer'], ['nordlys', 'seller']], [['ledger_marsh', 'self_report', 'I bought Slack Water III this spring from Nordlys.']]);
        $ev(['event_type' => EventType::DealerReportedSale, 'artist' => 'haddad', 'work' => 'had1', 'event_date_start' => $d(62), 'date_precision' => 'month', 'announced_on' => $d(60), 'price_basis' => 'undisclosed'],
            [['marsh', 'buyer'], ['nordlys', 'seller']], [['nordlys_report', 'dealer_report', 'Low Water, Corniche — placed with Helena Marsh-Duval.'], ['ledger_marsh', 'self_report', null, true]]);
        $ev(['event_type' => EventType::SelfReportedPurchase, 'artist' => 'tallaksen', 'work' => 'tal2', 'date_precision' => 'unknown', 'announced_on' => $d(3), 'identification_level' => 'probable'],
            [['marsh', 'buyer']], [['ledger_marsh', 'self_report', 'I have a grey Neap painting too, I don’t recall when.']]);
        $ev(['event_type' => EventType::DocumentedHolding, 'artist' => 'vence', 'work' => 'ven_u2', 'event_date_start' => '2025-03-01', 'date_precision' => 'day'],
            [['marsh_f', 'owner']], [['mdf_catalogue', 'catalogue']]);
        $ev(['event_type' => EventType::Gift, 'artist' => 'wierzbicki', 'work' => 'wie1', 'event_date_start' => $d(35), 'date_precision' => 'day', 'preserved_wording' => 'Gift of the Marsh-Duval Foundation, in honour of the artist, '.$d(35)->format('Y')],
            [['marsh_f', 'donor'], ['halden', 'recipient']], [['halden_gift', 'institutional_record']]);
        $ev(['event_type' => EventType::Loan, 'artist' => 'okonjo', 'work' => 'oko1', 'event_date_start' => $d(50), 'event_date_end' => $d(-60), 'date_precision' => 'range', 'venue' => 'Halden Museum of Contemporary Art',
            'preserved_wording' => 'On loan from the collection of Kenji Arakawa'],
            [['arakawa', 'lender'], ['halden', 'institution']], [['halden_loan', 'institutional_record']]);
        // Conflicting dates for Arakawa's purchase of Corridor for Two Weavers.
        $c1 = $ev(['event_type' => EventType::SelfReportedPurchase, 'artist' => 'okonjo', 'work' => 'oko1', 'event_date_start' => '2022-01-01', 'date_precision' => 'year', 'announced_on' => '2024-02-11'],
            [['arakawa', 'buyer']], [['ledger_arakawa_int', 'self_report', 'I bought the corridor piece the year it was made.']]);
        $c2 = $ev(['event_type' => EventType::DealerReportedSale, 'artist' => 'okonjo', 'work' => 'oko1', 'event_date_start' => '2023-09-01', 'date_precision' => 'month', 'announced_on' => '2023-09-20'],
            [['arakawa', 'buyer'], ['ochre', 'seller']], [['ochre_report', 'dealer_report', 'Placed with Kenji Arakawa in September.']]);
        $this->ledger->linkContradiction($c1, $c2, $this->editor, 'Collector interview gives 2022; gallery report gives September 2023.');

        $ev(['event_type' => EventType::AnonymousReportedSale, 'artist' => 'tallaksen', 'work' => 'tal1', 'event_date_start' => $d(2), 'date_precision' => 'day', 'venue' => 'Northlight Art Fair',
            'price_basis' => 'reported_range', 'price_low' => 40000, 'price_high' => 60000, 'currency' => 'EUR', 'first_seen_at' => $d(0)->subHours(7)],
            [[null, 'anonymous_buyer', 'a European collection'], ['nordlys', 'seller']], [['ledger_fair', 'press']]);
        $ev(['event_type' => EventType::AskingPrice, 'artist' => 'okonjo', 'work' => 'oko2', 'event_date_start' => $d(2), 'date_precision' => 'day', 'venue' => 'Northlight Art Fair',
            'price_basis' => 'asking', 'price_amount' => 85000, 'currency' => 'USD'], [['ochre', 'gallery']], [['ledger_fair', 'press']]);
        $ev(['event_type' => EventType::Agency, 'artist' => 'vence', 'event_date_start' => $d(72), 'date_precision' => 'day', 'venue' => 'Larchmont & Rowe', 'identification_level' => 'artist_known_work_unspecified'],
            [['sigrid', 'agent']], [['ledger_agent', 'press', null]]);
        $ev(['event_type' => EventType::Consignment, 'artist' => 'vence', 'work' => 'ven_u3', 'event_date_start' => $d(72), 'date_precision' => 'day', 'venue' => 'Larchmont & Rowe'],
            [['ochre', 'consignor']], [['ledger_agent', 'press']]);
        $ev(['event_type' => EventType::RepresentationChange, 'artist' => 'tallaksen', 'event_date_start' => $d(25), 'date_precision' => 'day'],
            [['nordlys', 'gallery']], [['pr_tal', 'dealer_report'], ['ledger_tal', 'press', null, true]]);
        $ev(['event_type' => EventType::InstitutionalAcquisition, 'artist' => 'lin', 'work' => 'lin1', 'event_date_start' => $d(5), 'date_precision' => 'day', 'first_seen_at' => $d(0)->subHours(10),
            'preserved_wording' => 'Purchased with funds from the Acquisitions Committee'],
            [['halden', 'recipient']], [['halden_acc', 'institutional_record']]);
        $ev(['event_type' => EventType::InstitutionalSoloShow, 'artist' => 'haddad', 'event_date_start' => $d(-45), 'event_date_end' => $d(-140), 'date_precision' => 'range', 'venue' => 'Halden Museum of Contemporary Art'],
            [['halden', 'institution']], [['halden_haddad', 'institutional_record']]);
        $ev(['event_type' => EventType::InstitutionalSoloShow, 'artist' => 'wierzbicki', 'event_date_start' => $d(48), 'date_precision' => 'month', 'venue' => 'Halden Museum of Contemporary Art'],
            [['halden', 'institution']], [['mer_prev1', 'press']]);
        $ev(['event_type' => EventType::DealerReportedSale, 'artist' => 'ambrose', 'work' => 'amb1', 'event_date_start' => $d(17), 'date_precision' => 'month', 'price_basis' => 'undisclosed'],
            [['okafor', 'buyer']], [['amb_sale', 'dealer_report', null]]);

        // Pending review items.
        $ev(['event_type' => EventType::DocumentedAppearance, 'artist' => 'okonjo', 'identification_level' => 'probable', 'event_date_start' => $d(4), 'date_precision' => 'day', 'first_seen_at' => $d(0)->subHours(9)],
            [['okafor', 'owner']], [['plinth_okafor', 'press']], false);
        $ev(['event_type' => EventType::SelfReportedPurchase, 'artist' => 'lin', 'work' => 'lin1', 'identification_level' => 'probable', 'date_precision' => 'unknown', 'first_seen_at' => $d(0)->subHours(1)],
            [['arakawa', 'buyer']], [['ledger_lin_buy', 'self_report', 'Arakawa told the Ledger he had “just added” a Lin video.']], false);

        // ---- Auctions -----------------------------------------------------
        $sale = fn (string $house, string $title, $date) => AuctionSale::create(['house_actor_id' => $X[$house]->id, 'title' => $title, 'sale_date' => $date, 'data_source_id' => $src['lots']->id]);
        $lot = function (AuctionSale $s, string $n, string $artist, ?string $work, string $status, array $p = []) use ($A, $W) {
            $title = $work ? $W[$work]->title.($W[$work]->edition_number ? ' (ed. '.$W[$work]->edition_number.'/'.$W[$work]->edition_size.')' : '') : 'Untitled';

            return Lot::create($p + ['auction_sale_id' => $s->id, 'lot_number' => $n, 'artist_id' => $A[$artist]->id, 'work_id' => $work ? $W[$work]->id : null,
                'catalogued_title' => $title, 'currency' => 'USD', 'status' => $status]);
        };
        $s1 = $sale('larch', 'Contemporary Day Sale', '2019-11-14');
        $lot($s1, '112', 'vence', 'ven_u1', 'sold', ['estimate_low' => 20000, 'estimate_high' => 30000, 'hammer_price' => 26000, 'price_with_premium' => 32500]);
        $lot($s1, '113', 'vence', 'ven_imp1', 'sold', ['estimate_low' => 12000, 'estimate_high' => 18000, 'hammer_price' => 14000, 'price_with_premium' => 17500]);
        $s2 = $sale('haver', 'Post-War and Contemporary', '2021-03-09');
        $lot($s2, '45', 'vence', 'ven_imp2', 'sold', ['estimate_low' => 10000, 'estimate_high' => 15000, 'hammer_price' => 15000, 'price_with_premium' => 18750, 'currency' => 'GBP', 'fx_to_usd' => 1.389]);
        $lot($s2, '46', 'vence', 'ven_u2', 'bought_in', ['estimate_low' => 25000, 'estimate_high' => 35000, 'currency' => 'GBP', 'fx_to_usd' => 1.389]);
        $s3 = $sale('larch', 'Contemporary Day Sale', '2023-05-17');
        $lot($s3, '201', 'vence', 'ven_u1', 'sold', ['estimate_low' => 30000, 'estimate_high' => 40000, 'hammer_price' => 44000, 'price_with_premium' => 55000]);
        $lot($s3, '202', 'vence', 'ven_imp3', 'withdrawn', ['estimate_low' => 14000, 'estimate_high' => 18000]);
        $s4 = $sale('larch', 'Contemporary Evening', $d(72)->toDateString());
        $lot($s4, '18', 'vence', 'ven_u3', 'sold', ['estimate_low' => 35000, 'estimate_high' => 45000, 'hammer_price' => 38000, 'price_with_premium' => 47500,
            'correction_note' => 'Premium restated by the house after sale (was 46,800).']);
        $lot($s4, '19', 'wierzbicki', 'wie2', 'unknown', ['estimate_low' => 3000, 'estimate_high' => 5000]);
        $s5 = $sale('lusi', 'Arte Moderna e Contemporânea', '2024-10-02');
        $lot($s5, '77', 'wierzbicki', 'wie2', 'bought_in', ['estimate_low' => 2500, 'estimate_high' => 4000, 'currency' => 'EUR', 'fx_to_usd' => 1.104]);
        $lot($s5, '78', 'vence', null, 'sold', ['estimate_low' => 6000, 'estimate_high' => 9000, 'hammer_price' => 7000, 'price_with_premium' => 8750, 'currency' => 'EUR', 'fx_to_usd' => 1.104, 'attribution_text' => 'Attributed to']);
        $s6 = $sale('haver', 'New Now', $d(6)->toDateString());
        $l = $lot($s6, '9', 'tallaksen', 'tal2', 'bought_in', ['estimate_low' => 18000, 'estimate_high' => 25000, 'currency' => 'GBP', 'fx_to_usd' => 1.27]);
        $l->forceFill(['created_at' => $d(0)->subHours(12)])->save();
        $l = $lot($s6, '10', 'okonjo', 'oko2', 'sold', ['estimate_low' => 40000, 'estimate_high' => 60000, 'hammer_price' => 52000, 'price_with_premium' => 65000, 'currency' => 'GBP', 'fx_to_usd' => 1.27]);
        $l->forceFill(['created_at' => $d(0)->subHours(12)])->save();
        $s7 = $sale('larch', 'Contemporary Day Sale', $d(-12)->toDateString());
        $lot($s7, '140', 'tallaksen', 'tal1', 'upcoming', ['estimate_low' => 30000, 'estimate_high' => 50000]);
        $lot($s7, '141', 'vence', 'ven_u2', 'upcoming', ['estimate_low' => 30000, 'estimate_high' => 40000]);

        // ---- Movement dossier ---------------------------------------------
        $movement = Movement::create(['name' => 'Tidal Formalism', 'slug' => 'tidal-formalism', 'label_kind' => 'critic_proposed', 'status' => 'in_review',
            'working_definition' => 'Draft: painting that takes the duration and physical conditions of its making as subject, often keyed to tides or weather.',
            'counterarguments' => 'Albers (Kunstblatt Nord) reads the label as Color Field painting repackaged for an ecological market. Haddad rejects her inclusion.',
            'geographic_context' => 'Uses cluster in Bergen, Beirut and São Paulo; the oldest use found in the archive is Portuguese-language regional criticism from 2019.']);
        $movement->terms()->createMany([['term' => 'Tidal Formalism'], ['term' => 'formalismo das marés', 'language' => 'pt'], ['term' => 'Gezeitenformalismus', 'language' => 'de']]);
        $claims = Claim::where('label_term', 'Tidal Formalism')->get();
        $movement->claims()->attach($claims->mapWithKeys(fn ($c) => [$c->id => ['is_counterexample' => in_array($c->stance, ['disputes', 'rejects'], true)]])->all());
        $rejection = $claims->firstWhere('speaker_role', 'artist');
        $movement->artists()->attach([
            $A['tallaksen']->id => ['artist_rejects_grouping' => false, 'rejection_claim_id' => null],
            $A['costa_sp']->id => ['artist_rejects_grouping' => false, 'rejection_claim_id' => null],
            $A['haddad']->id => ['artist_rejects_grouping' => true, 'rejection_claim_id' => $rejection?->id],
        ]);

        // ---- Historian's watchlist and a note --------------------------------
        $historian = User::where('email', 'historian@observatory.test')->first();
        if ($historian) {
            foreach ([$A['tallaksen'], $A['haddad'], $A['lin'], $X['marsh']] as $w) {
                WatchlistItem::firstOrCreate(['user_id' => $historian->id, 'watchable_type' => $w->getMorphClass(), 'watchable_id' => $w->id]);
            }
            $historian->notes()->create(['notable_type' => 'artist', 'notable_id' => $A['tallaksen']->id, 'investigation' => 'Tidal formalism',
                'body' => 'Check whether Ferreyra’s 2019 essay was known to Sandoval — earlier use, different scene.', 'is_private' => true]);
        }
    }
}
