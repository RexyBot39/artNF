<?php

namespace App\Providers;

use App\Models\Actor;
use App\Models\Artist;
use App\Models\Claim;
use App\Models\Document;
use App\Models\DocumentMention;
use App\Models\Event;
use App\Models\Movement;
use App\Models\Source;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Relation::enforceMorphMap([
            'artist' => Artist::class,
            'actor' => Actor::class,
            'document' => Document::class,
            'event' => Event::class,
            'movement' => Movement::class,
            'claim' => Claim::class,
            'mention' => DocumentMention::class,
            'source' => Source::class,
            'user' => User::class,
        ]);

        Gate::define('edit', fn (User $user) => $user->isEditor());

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
