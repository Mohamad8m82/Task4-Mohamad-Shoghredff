<?php

namespace Tests\Unit;

use App\Contracts\Notifications\BidNotifierInterface;
use App\Contracts\Repositories\BidRepositoryInterface;
use App\Enums\BidStatus;
use App\Enums\ProjectStatus;
use App\Models\Bid;
use App\Models\Project;
use App\Models\User;
use App\Services\AttachmentService;
use App\Services\BidService;
use App\Services\MarketplaceCacheService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Mockery;
use Tests\TestCase;

class BidServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_create_can_be_exercised_without_a_real_database(): void
    {
        $repository = Mockery::mock(BidRepositoryInterface::class);
        $notifier = Mockery::mock(BidNotifierInterface::class);
        $attachments = Mockery::mock(AttachmentService::class);
        $cache = Mockery::mock(MarketplaceCacheService::class);
        $service = new BidService($repository, $notifier, $attachments, $cache);

        $project = new Project(['id' => 10]);
        $project->id = 10;
        $freelancer = new User(['id' => 20]);
        $freelancer->id = 20;
        $createdBid = new Bid(['id' => 55]);
        $createdBid->id = 55;

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $repository->shouldReceive('create')
            ->once()
            ->with(Mockery::subset([
                'project_id' => 10,
                'freelancer_id' => 20,
                'status' => BidStatus::PENDING,
            ]))
            ->andReturn($createdBid);

        $attachments->shouldReceive('storeUploadedFiles')
            ->once()
            ->with($createdBid, []);

        $notifier->shouldReceive('bidCreated')->once()->with($createdBid);
        $repository->shouldReceive('findDetails')->once()->with($createdBid)->andReturn($createdBid);

        $result = $service->create($project, $freelancer, [
            'proposed_amount' => 1200,
            'cover_letter' => 'Detailed cover letter for the bid.',
            'delivery_days' => 10,
        ]);

        $this->assertSame($createdBid, $result);
    }

    public function test_accept_can_be_verified_without_hitting_the_database(): void
    {
        $repository = Mockery::mock(BidRepositoryInterface::class);
        $notifier = Mockery::mock(BidNotifierInterface::class);
        $attachments = Mockery::mock(AttachmentService::class);
        $cache = Mockery::mock(MarketplaceCacheService::class);
        $service = new BidService($repository, $notifier, $attachments, $cache);

        $pendingBid = Mockery::mock(Bid::class)->makePartial();
        $pendingBid->status = BidStatus::PENDING;

        $acceptedBid = Mockery::mock(Bid::class)->makePartial();
        $acceptedBid->status = BidStatus::ACCEPTED;
        $acceptedBid->setRelation('project', Mockery::mock(Project::class)->makePartial());

        $acceptedBid->project->shouldReceive('update')->once()->with([
            'status' => ProjectStatus::IN_PROGRESS,
        ]);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(fn (callable $callback) => $callback());

        $repository->shouldReceive('markAccepted')->once()->with($pendingBid)->andReturn($acceptedBid);
        $repository->shouldReceive('rejectOtherProjectBids')->once()->with($acceptedBid)->andReturn(new Collection);
        $cache->shouldReceive('invalidateOpenProjects')->once();
        $notifier->shouldReceive('bidAccepted')->once()->with($acceptedBid);
        $notifier->shouldReceive('bidsAutomaticallyRejected')->once()->with(Mockery::type(Collection::class));
        $repository->shouldReceive('findDetails')->once()->with($acceptedBid)->andReturn($acceptedBid);

        $result = $service->accept($pendingBid);

        $this->assertSame($acceptedBid, $result);
    }
}
