<?php

namespace App\Models;

use App\Enums\BidStatus;
use Database\Factories\BidFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Bid extends Model
{
    /** @use HasFactory<BidFactory> */
    use HasFactory;

    protected $fillable = [
        'project_id',
        'freelancer_id',
        'proposed_amount',
        'cover_letter',
        'delivery_days',
        'status',
        'accepted_at',
        'rejected_at',
    ];

    protected function casts(): array
    {
        return [
            'proposed_amount' => 'decimal:2',
            'status' => BidStatus::class,
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', BidStatus::PENDING);
    }

    public function scopeAccepted(Builder $query): Builder
    {
        return $query->where('status', BidStatus::ACCEPTED);
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', BidStatus::REJECTED);
    }
}
