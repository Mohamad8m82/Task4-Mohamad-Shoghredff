<?php

namespace App\Jobs;

use App\Models\Bid;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendBidAcceptedEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [60, 300, 900];

    public function __construct(
        public readonly int $bidId,
    ) {
        $this->afterCommit();
        $this->onQueue('notifications');
    }

    public function handle(): void
    {
        $bid = Bid::query()
            ->with(['freelancer', 'project.client'])
            ->find($this->bidId);

        if (! $bid || ! $bid->freelancer || ! $bid->project) {
            return;
        }

        Mail::raw(
            "Good news. Your bid for \"{$bid->project->title}\" has been accepted on HireHub.",
            function ($message) use ($bid): void {
                $message
                    ->to($bid->freelancer->email, $bid->freelancer->full_name)
                    ->subject('HireHub Bid Accepted');
            },
        );
    }
}
