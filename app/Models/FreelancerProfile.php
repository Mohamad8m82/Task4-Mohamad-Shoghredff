<?php

namespace App\Models;

use App\Enums\AvailabilityStatus;
use Database\Factories\FreelancerProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class FreelancerProfile extends Model
{
    /** @use HasFactory<FreelancerProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'bio',
        'hourly_rate',
        'avatar_path',
        'phone',
        'availability_status',
        'portfolio_links',
        'skills_summary',
    ];

    protected $appends = [
        'avatar_url',
        'formatted_hourly_rate',
    ];

    protected function casts(): array
    {
        return [
            'hourly_rate' => 'decimal:2',
            'availability_status' => AvailabilityStatus::class,
            'portfolio_links' => 'array',
            'skills_summary' => 'array',
        ];
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->avatar_path
                ? Storage::disk('public')->url($this->avatar_path)
                : url('/images/default-avatar.svg'),
        );
    }

    protected function formattedHourlyRate(): Attribute
    {
        return Attribute::make(
            get: fn (): string => '$'.number_format((float) $this->hourly_rate, 2).' / hr',
        );
    }

    protected function phone(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): ?string => $value === null
                ? null
                : '+'.ltrim(preg_replace('/\D+/', '', $value) ?? '', '+'),
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'freelancer_skill', 'user_id', 'skill_id', 'user_id', 'id')
            ->withPivot('years_of_experience');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('availability_status', AvailabilityStatus::AVAILABLE);
    }
}
