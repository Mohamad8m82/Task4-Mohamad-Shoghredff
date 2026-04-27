<?php

namespace App\Models;

use App\Enums\AvailabilityStatus;
use App\Enums\BidStatus;
use App\Enums\UserRole;
use App\Support\MarketplaceCacheKeys;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'city_id',
        'first_name',
        'last_name',
        'email',
        'password',
        'role',
        'is_active',
        'is_verified',
        'is_founder',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'full_name',
        'member_since_human',
    ];

    
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
            'is_founder' => 'boolean',
        ];
    }

    protected function password(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): ?string => $value === null
                ? null
                : (Hash::needsRehash($value) ? Hash::make($value) : $value),
        );
    }

    protected function fullName(): Attribute
    {
        return Attribute::make(
            get: fn (): string => trim("{$this->first_name} {$this->last_name}"),
        );
    }

    protected function memberSinceHuman(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => $this->created_at?->format('\M\e\m\b\e\r \s\i\n\c\e F Y'),
        );
    }

    protected function averageRating(): Attribute
    {
        return Attribute::make(
            get: function (): ?float {
                $cachedAverage = Cache::get(MarketplaceCacheKeys::freelancerRating($this->getKey()));

                if (is_array($cachedAverage) && array_key_exists('average', $cachedAverage)) {
                    return $cachedAverage['average'];
                }

                $average = $this->getAttribute('received_reviews_avg_rating');

                if ($average !== null) {
                    return round((float) $average, 1);
                }

                if ($this->relationLoaded('receivedReviews')) {
                    $calculated = $this->receivedReviews->avg('rating');

                    return $calculated === null ? null : round((float) $calculated, 1);
                }

                return null;
            },
        );
    }

    protected function ratingDisplay(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->average_rating === null
                ? 'No reviews yet'
                : number_format($this->average_rating, 1).' '."\u{2B50}",
        );
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function country(): HasOneThrough
    {
        return $this->hasOneThrough(Country::class, City::class, 'id', 'id', 'city_id', 'country_id');
    }

    public function freelancerProfile(): HasOne
    {
        return $this->hasOne(FreelancerProfile::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'freelancer_skill')
            ->withPivot('years_of_experience');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'client_id');
    }

    public function awardedProjects(): HasManyThrough
    {
        return $this->hasManyThrough(Project::class, Bid::class, 'freelancer_id', 'id', 'id', 'project_id')
            ->where('bids.status', BidStatus::ACCEPTED);
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class, 'freelancer_id');
    }

    public function givenReviews(): HasMany
    {
        return $this->hasMany(Review::class, 'client_id');
    }

    public function receivedReviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function requestLogs(): HasMany
    {
        return $this->hasMany(RequestLog::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('is_verified', true);
    }

    public function scopeClients(Builder $query): Builder
    {
        return $query->where('role', UserRole::CLIENT);
    }

    public function scopeFreelancers(Builder $query): Builder
    {
        return $query->where('role', UserRole::FREELANCER);
    }

    public function scopeAvailableNow(Builder $query): Builder
    {
        return $query->whereHas('freelancerProfile', fn (Builder $profileQuery): Builder => $profileQuery->where(
            'availability_status',
            AvailabilityStatus::AVAILABLE,
        ));
    }

    public function scopeTopRated(Builder $query): Builder
    {
        return $query->orderByDesc('received_reviews_avg_rating');
    }

    public function isClient(): bool
    {
        return $this->role === UserRole::CLIENT;
    }

    public function isFreelancer(): bool
    {
        return $this->role === UserRole::FREELANCER;
    }

    public function isFounder(): bool
    {
        return $this->is_founder;
    }
}
