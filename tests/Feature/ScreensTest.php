<?php

namespace Tests\Feature;

use App\Models\Actor;
use App\Models\Artist;
use App\Models\Document;
use App\Models\Event;
use App\Models\Movement;
use App\Models\Source;
use App\Models\User;
use App\Models\Writer;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every screen renders against the demo dataset, and access rules hold. */
class ScreensTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function historian(): User
    {
        return User::where('email', 'historian@observatory.test')->first();
    }

    private function editor(): User
    {
        return User::where('email', 'editor@observatory.test')->first();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();
    }

    public function test_all_reader_screens_render(): void
    {
        $tal = Artist::where('display_name', 'Ingeborg Tallaksen')->first();
        $vence = Artist::where('display_name', 'Dario Vence')->first();
        $ambrose = Artist::where('display_name', 'Ruth Ambrose-Kell')->first();
        $meridian = Source::where('slug', 'meridian-review')->first();
        $urls = [
            '/', '/?scope=all', '/?scope=all&days=30',
            '/reading-room', "/reading-room/{$meridian->slug}", "/reading-room/{$meridian->slug}/issues/{$meridian->issues()->first()->id}",
            '/documents/'.Document::first()->id,
            '/coverage', '/coverage?window=365',
            '/artists', '/artists?path=institutional_recognition', '/artists?path=new_market_evidence&period=1095', '/artists?path=late_career_rediscovery&period=1095',
            "/artists/{$tal->id}", "/artists/{$vence->id}", "/artists/compare?a={$tal->id}&b={$vence->id}",
            '/atlas', '/atlas/tidal-formalism', '/writers/'.Writer::first()->id,
            '/collectors', '/collectors/'.Actor::where('name', 'Helena Marsh-Duval')->first()->id.'?window=all',
            "/market?artist={$vence->id}", "/market?artist={$vence->id}&basis=hammer", "/market?work={$vence->works()->first()->id}",
            '/market?view=gallery', '/market?view=fair', '/market?view=asking', '/market?view=upcoming', "/market?artist={$ambrose->id}",
            '/notebook', '/sources', '/search?q=tidal',
        ];
        $this->actingAs($this->historian());
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_review_queue_is_editor_only(): void
    {
        $this->actingAs($this->historian())->get('/review')->assertForbidden();
        $this->actingAs($this->editor())->get('/review')->assertOk()->assertSee('Documented appearance');
    }

    public function test_editor_can_accept_pending_event(): void
    {
        $pending = Event::where('review_status', 'pending')->where('event_type', 'self_reported_purchase')->first();
        $this->actingAs($this->editor())->post("/review/events/{$pending->id}", ['decision' => 'accept'])->assertRedirect();
        $this->assertSame('accepted', $pending->fresh()->review_status->value);
    }

    public function test_reader_cannot_publish_movement(): void
    {
        $m = Movement::first();
        $this->actingAs($this->historian())->put("/atlas/{$m->slug}", ['status' => 'published', 'label_kind' => 'critic_proposed'])->assertForbidden();
    }

    public function test_movement_needs_counterarguments_to_publish(): void
    {
        $m = Movement::first();
        $this->actingAs($this->editor())->from("/atlas/{$m->slug}")
            ->put("/atlas/{$m->slug}", ['status' => 'published', 'label_kind' => 'critic_proposed', 'working_definition' => 'x', 'counterarguments' => ''])
            ->assertSessionHasErrors('status');
        $this->assertNotSame('published', $m->fresh()->status);
    }

    public function test_notes_are_private_to_author(): void
    {
        $tal = Artist::where('display_name', 'Ingeborg Tallaksen')->first();
        $this->actingAs($this->editor())->get("/artists/{$tal->id}")->assertDontSee('Ferreyra’s 2019 essay was known');
        $this->actingAs($this->historian())->get("/artists/{$tal->id}")->assertSee('Ferreyra’s 2019 essay was known');
    }

    public function test_watchlist_toggle_and_export(): void
    {
        $vence = Artist::where('display_name', 'Dario Vence')->first();
        $this->actingAs($this->historian())->post('/watchlist', ['type' => 'artist', 'id' => $vence->id])->assertRedirect();
        $this->assertTrue($this->historian()->watchlist()->where('watchable_id', $vence->id)->exists());

        $res = $this->get('/notebook/export?investigation=Tidal+formalism')->assertOk();
        $this->assertStringContainsString('## Bibliography', $res->getContent());
        $this->assertStringContainsString('Stain, Weather, Time', $res->getContent());
    }

    public function test_nominated_source_starts_without_rights(): void
    {
        $this->actingAs($this->historian())->post('/sources/nominate', ['name' => 'Small Press Quarterly', 'family' => 'regional'])->assertRedirect();
        $s = Source::where('name', 'Small Press Quarterly')->first();
        $this->assertSame('target', $s->rights_status);
        $this->assertFalse($s->fresh()->may_process_text);
    }

    public function test_sparse_comparables_show_explanation(): void
    {
        $w = Artist::where('display_name', 'Tomasz Wierzbicki')->first();
        $this->actingAs($this->historian())->get("/market?artist={$w->id}")->assertSee('Sparse data');
    }
}
