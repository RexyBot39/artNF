<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isEditor(): bool
    {
        return in_array($this->role, ['editor', 'admin'], true);
    }

    public function watchlist(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(WatchlistItem::class);
    }

    public function notes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function savedSearches(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SavedSearch::class);
    }

    /** IDs of watched artists, for the personal briefing toggle. */
    public function watchedArtistIds(): array
    {
        return $this->watchlist()->where('watchable_type', (new Artist)->getMorphClass())->pluck('watchable_id')->all();
    }

    public function watchedActorIds(): array
    {
        return $this->watchlist()->where('watchable_type', (new Actor)->getMorphClass())->pluck('watchable_id')->all();
    }
}
