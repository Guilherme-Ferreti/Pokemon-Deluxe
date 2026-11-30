<?php

declare(strict_types=1);

namespace Shared\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Override;
use Shared\Casts\AsIncubatorIndexes;
use Shared\ValueObjects\IncubatorIndex;

/**
 * @property string $id
 * @property string $name
 * @property string $email
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property list<IncubatorIndex> $purchased_incubator_indexes
 * @property int $money
 * @property int $mission_streak
 * @property CarbonImmutable|null $streak_last_completed_on
 * @property CarbonImmutable|null $last_reroll_on
 * @property bool $is_xp_share_enabled
 * @property int $best_tower_floor
 * @property int $battle_points
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read EloquentCollection<int, Pokemon> $pokemon
 * @property-read EloquentCollection<int, Incubation> $incubations
 * @property-read EloquentCollection<int, Battle> $battles
 * @property-read EloquentCollection<int, EliteFourRun> $eliteFourRuns
 * @property-read EloquentCollection<int, TowerRun> $towerRuns
 * @property-read EloquentCollection<int, TradeListing> $tradeListings
 * @property-read EloquentCollection<int, TradeOffer> $tradeOffers
 * @property-read Encounter|null $encounter
 * @property-read EloquentCollection<int, UserMission> $missions
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
final class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'email_verified_at'           => 'datetime',
            'password'                    => 'hashed',
            'purchased_incubator_indexes' => AsIncubatorIndexes::class,
            'money'                       => 'integer',
            'mission_streak'              => 'integer',
            'streak_last_completed_on'    => 'immutable_date',
            'last_reroll_on'              => 'immutable_date',
            'is_xp_share_enabled'         => 'boolean',
            'best_tower_floor'            => 'integer',
            'battle_points'               => 'integer',
        ];
    }

    /**
     * @return HasMany<Pokemon, $this>
     */
    public function pokemon(): HasMany
    {
        return $this->hasMany(Pokemon::class);
    }

    /**
     * @return HasMany<Incubation, $this>
     */
    public function incubations(): HasMany
    {
        return $this->hasMany(Incubation::class);
    }

    /**
     * @return HasMany<InventoryItem, $this>
     */
    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    /**
     * @return HasMany<Battle, $this>
     */
    public function battles(): HasMany
    {
        return $this->hasMany(Battle::class);
    }

    /**
     * @return HasMany<EliteFourRun, $this>
     */
    public function eliteFourRuns(): HasMany
    {
        return $this->hasMany(EliteFourRun::class);
    }

    /**
     * @return HasMany<TowerRun, $this>
     */
    public function towerRuns(): HasMany
    {
        return $this->hasMany(TowerRun::class);
    }

    /**
     * @return HasMany<TradeListing, $this>
     */
    public function tradeListings(): HasMany
    {
        return $this->hasMany(TradeListing::class);
    }

    /**
     * @return HasMany<TradeOffer, $this>
     */
    public function tradeOffers(): HasMany
    {
        return $this->hasMany(TradeOffer::class);
    }

    /**
     * @return HasOne<Encounter, $this>
     */
    public function encounter(): HasOne
    {
        return $this->hasOne(Encounter::class);
    }

    /**
     * @return HasMany<UserMission, $this>
     */
    public function missions(): HasMany
    {
        return $this->hasMany(UserMission::class);
    }
}
