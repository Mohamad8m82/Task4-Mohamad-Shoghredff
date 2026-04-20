<?php

namespace App\Models;

use App\Enums\BidStatus;
use App\Enums\ProjectBudgetType;
use App\Enums\ProjectStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    protected $fillable = [
        'client_id',
        'title',
        'description',
        'budget_type',
        'fixed_budget',
        'hourly_rate',
        'deadline_at',
        'status',
    ];

    protected $appends = [
        'formatted_budget',
        'days_remaining',
    ];

    protected function casts(): array
    {
        return [
            'budget_type' => ProjectBudgetType::class,
            'status' => ProjectStatus::class,
            'fixed_budget' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'deadline_at' => 'date',
        ];
    }

    protected function formattedBudget(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->budget_type->isHourly()
                ? '$'.number_format((float) $this->hourly_rate, 2).' / hr'
                : '$'.number_format((float) $this->fixed_budget, 2),
        );
    }

    protected function daysRemaining(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                if ($this->deadline_at === null) {
                    return 'Expired';
                }

                $days = now()->startOfDay()->diffInDays($this->deadline_at, false);

                return $days < 0 ? 'Expired' : "{$days} days left";
            },
        );
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class);
    }

    public function acceptedBid(): HasOne
    {
        return $this->hasOne(Bid::class)->where('status', BidStatus::ACCEPTED);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', ProjectStatus::OPEN);
    }

    public function scopeMinimumBudget(Builder $query, float|int $amount): Builder
    {
        return $query->where(function (Builder $budgetQuery) use ($amount): void {
            $budgetQuery
                ->where(function (Builder $fixedQuery) use ($amount): void {
                    $fixedQuery->where('budget_type', ProjectBudgetType::FIXED)
                        ->where('fixed_budget', '>=', $amount);
                })
                ->orWhere(function (Builder $hourlyQuery) use ($amount): void {
                    $hourlyQuery->where('budget_type', ProjectBudgetType::HOURLY)
                        ->where('hourly_rate', '>=', $amount);
                });
        });
    }

    public function scopePublishedThisMonth(Builder $query): Builder
    {
        return $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
    }
}
