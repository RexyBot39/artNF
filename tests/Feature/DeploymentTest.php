<?php

namespace Tests\Feature;

use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeploymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seed_creates_no_demo_accounts_or_data(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertSame(0, User::count());
        $this->assertTrue(Source::where('rights_status', 'target')->exists());
        $this->assertFalse(Source::where('rights_status', 'licensed')->exists());
    }

    public function test_create_user_command(): void
    {
        $this->artisan('observatory:create-user', ['email' => 'curator@example.org', '--role' => 'editor', '--name' => 'Curator'])
            ->expectsQuestion('Password (at least 12 characters)', 'a-long-enough-passphrase')
            ->expectsQuestion('Repeat password', 'a-long-enough-passphrase')
            ->assertSuccessful();
        $this->assertTrue(User::where('email', 'curator@example.org')->first()->isEditor());
    }

    public function test_create_user_rejects_short_password(): void
    {
        $this->artisan('observatory:create-user', ['email' => 'x@example.org'])
            ->expectsQuestion('Password (at least 12 characters)', 'short')
            ->assertFailed();
        $this->assertSame(0, User::count());
    }
}
