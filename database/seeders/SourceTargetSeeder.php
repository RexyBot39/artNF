<?php

namespace Database\Seeders;

use App\Models\Source;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Plan §3 initial acquisition targets. These are listed as targets only: no
 * terms have been requested or agreed, so no use is permitted and nothing is
 * ingested from them until an editor records the agreed rights.
 */
class SourceTargetSeeder extends Seeder
{
    public const TARGETS = [
        'criticism' => [
            ['Artforum', 'US', 'en'], ['Frieze', 'UK', 'en'], ['Art in America', 'US', 'en'],
            ['e-flux Criticism', 'US', 'en'], ['e-flux Journal', 'US', 'en'], ['October', 'US', 'en'],
            ['Texte zur Kunst', 'DE', 'de'], ['The Brooklyn Rail', 'US', 'en'], ['Hyperallergic', 'US', 'en'],
        ],
        'trade' => [
            ['ARTnews', 'US', 'en'], ['The Art Newspaper', 'UK', 'en'], ['ArtReview', 'UK', 'en'],
            ['Artnet News', 'US', 'en'], ['Artsy Editorial', 'US', 'en'],
        ],
        'architecture' => [
            ['Architectural Digest', 'US', 'en'], ['Architectural Record', 'US', 'en'], ['The Architectural Review', 'UK', 'en'],
            ['Domus', 'IT', 'it'], ['Dezeen', 'UK', 'en'], ["The Architect's Newspaper", 'US', 'en'], ['e-flux Architecture', 'US', 'en'],
        ],
        'general_press' => [
            ['The New York Times — Arts', 'US', 'en'], ['T Magazine', 'US', 'en'], ['Forbes', 'US', 'en'],
            ['Financial Times', 'UK', 'en'], ['HTSI', 'UK', 'en'], ['The Guardian', 'UK', 'en'], ['The Wall Street Journal', 'US', 'en'],
        ],
        'regional' => [
            ['ArtAsiaPacific', 'HK', 'en'], ['Ocula', 'NZ', 'en'], ['Contemporary And (C&)', 'DE', 'en'],
            ['ArtNexus', 'CO', 'es'], ['Art India', 'IN', 'en'],
        ],
        'sales' => [
            ['Artnet Price Database', 'US', 'en'],
        ],
    ];

    public function run(): void
    {
        foreach (self::TARGETS as $family => $rows) {
            foreach ($rows as [$name, $territory, $lang]) {
                Source::firstOrCreate(['slug' => Str::slug($name)], [
                    'name' => $name, 'family' => $family, 'territory' => $territory, 'language' => $lang,
                    'rights_status' => 'target', 'access_depth' => 'none', 'ingest_method' => 'manual',
                    'notes' => 'Initial acquisition target (plan §3). Terms not yet requested; no use permitted.',
                ]);
            }
        }
    }
}
