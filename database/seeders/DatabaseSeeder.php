<?php

namespace Database\Seeders;

use App\Enums\AvailabilityStatus;
use App\Models\Bid;
use App\Models\City;
use App\Models\Country;
use App\Models\FreelancerProfile;
use App\Models\Project;
use App\Models\Skill;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Storage::disk('public')->makeDirectory('seed');

        $cities = $this->seedLocations();
        $skills = $this->seedSkills();
        $tags = $this->seedTags();

        User::factory()->founder()->create([
            'city_id' => $cities->firstWhere('name', 'Amman')->id,
            'first_name' => 'HireHub',
            'last_name' => 'Founder',
            'email' => 'founder@hirehub.test',
        ]);

        $clients = User::factory()->count(4)->client()->create([
            'city_id' => fn () => $cities->random()->id,
        ]);

        $verifiedFreelancers = User::factory()->count(6)->freelancer()->create([
            'city_id' => fn () => $cities->random()->id,
        ]);

        $unverifiedFreelancers = User::factory()->count(2)->freelancer(false)->create([
            'city_id' => fn () => $cities->random()->id,
        ]);

        $this->seedFreelancerProfiles($verifiedFreelancers, $skills, true);
        $this->seedFreelancerProfiles($unverifiedFreelancers, $skills, false);
        $this->seedProjects($clients, $verifiedFreelancers, $tags);

        $this->command?->info('Founder login: founder@hirehub.test / password');
        $this->command?->info('Client login: client1@hirehub.test / password');
        $this->command?->info('Freelancer login: freelancer1@hirehub.test / password');
        $this->command?->info('Unverified freelancer login: unverified1@hirehub.test / password');
    }

    private function seedLocations(): Collection
    {
        $locations = [
            'Jordan' => ['Amman', 'Irbid', 'Aqaba'],
            'United Arab Emirates' => ['Dubai', 'Abu Dhabi', 'Sharjah'],
            'Saudi Arabia' => ['Riyadh', 'Jeddah', 'Dammam'],
        ];

        $cities = collect();

        foreach ($locations as $countryName => $cityNames) {
            $country = Country::query()->create(['name' => $countryName]);

            foreach ($cityNames as $cityName) {
                $cities->push(City::query()->create([
                    'country_id' => $country->id,
                    'name' => $cityName,
                ]));
            }
        }

        return $cities;
    }

    private function seedSkills(): Collection
    {
        return collect([
            'Laravel',
            'PHP',
            'MySQL',
            'REST APIs',
            'Flutter',
            'Vue.js',
            'React',
            'DevOps',
            'UI Design',
            'Copywriting',
        ])->map(fn (string $name) => Skill::query()->create(['name' => $name]));
    }

    private function seedTags(): Collection
    {
        return collect([
            'backend',
            'mobile',
            'api',
            'ui',
            'design',
            'devops',
            'database',
            'content',
            'integration',
            'dashboard',
        ])->map(fn (string $name) => Tag::query()->create(['name' => $name]));
    }

    private function seedFreelancerProfiles(Collection $freelancers, Collection $skills, bool $verified): void
    {
        foreach ($freelancers->values() as $index => $freelancer) {
            $selectedSkills = $skills->shuffle()->take(rand(3, 5))->values();

            $profile = FreelancerProfile::factory()->create([
                'user_id' => $freelancer->id,
                'availability_status' => $verified && $index < 4 ? AvailabilityStatus::AVAILABLE : AvailabilityStatus::BUSY,
                'skills_summary' => $selectedSkills->pluck('name')->all(),
                'phone' => '+96279'.str_pad((string) rand(1000000, 9999999), 7, '0', STR_PAD_LEFT),
            ]);

            $freelancer->skills()->sync(
                $selectedSkills->mapWithKeys(fn (Skill $skill): array => [
                    $skill->id => ['years_of_experience' => rand(1, 8)],
                ])->all(),
            );

            if (! $verified) {
                $profile->update([
                    'availability_status' => AvailabilityStatus::UNAVAILABLE,
                ]);
            }
        }

        $freelancers->each(function (User $freelancer, int $index): void {
            $freelancer->update([
                'email' => ($freelancer->is_verified ? 'freelancer' : 'unverified').($index + 1).'@hirehub.test',
            ]);
        });
    }

    private function seedProjects(Collection $clients, Collection $freelancers, Collection $tags): void
    {
        foreach ($clients->values() as $index => $client) {
            $client->update([
                'email' => 'client'.($index + 1).'@hirehub.test',
            ]);

            Project::factory()->count(3)->open()->for($client, 'client')->create()->each(function (Project $project) use ($freelancers, $tags): void {
                $project->tags()->sync($tags->shuffle()->take(rand(2, 4))->pluck('id'));
                $this->attachSeedFile($project, "project-{$project->id}-brief.txt", 'Project brief');

                $bidders = $freelancers->shuffle()->take(rand(2, 4));

                foreach ($bidders as $freelancer) {
                    Bid::factory()->for($project)->for($freelancer, 'freelancer')->create();
                }
            });

            $inProgressProject = Project::factory()->inProgress()->for($client, 'client')->create();
            $inProgressProject->tags()->sync($tags->shuffle()->take(3)->pluck('id'));
            $this->attachSeedFile($inProgressProject, "project-{$inProgressProject->id}-scope.txt", 'Project scope');
            $this->createBidLifecycle($inProgressProject, $freelancers, false);

            $closedProject = Project::factory()->closed()->for($client, 'client')->create();
            $closedProject->tags()->sync($tags->shuffle()->take(3)->pluck('id'));
            $this->attachSeedFile($closedProject, "project-{$closedProject->id}-handover.txt", 'Project handover notes');
            $this->createBidLifecycle($closedProject, $freelancers, true);
        }
    }

    private function createBidLifecycle(Project $project, Collection $freelancers, bool $createReviews): void
    {
        $bidders = $freelancers->shuffle()->take(3)->values();

        $acceptedBid = Bid::factory()->accepted()->for($project)->for($bidders->first(), 'freelancer')->create();
        $this->attachSeedFile($acceptedBid, "bid-{$acceptedBid->id}-portfolio.txt", 'Accepted bid portfolio');

        $bidders->slice(1)->each(function (User $freelancer) use ($project): void {
            Bid::factory()->rejected()->for($project)->for($freelancer, 'freelancer')->create();
        });

        if (! $createReviews) {
            return;
        }

        $project->reviews()->create([
            'project_id' => $project->id,
            'client_id' => $project->client_id,
            'rating' => rand(4, 5),
            'comment' => 'The project was delivered clearly and matched the initial requirements.',
        ]);

        $acceptedBid->freelancer->receivedReviews()->create([
            'project_id' => $project->id,
            'client_id' => $project->client_id,
            'rating' => rand(4, 5),
            'comment' => 'Professional communication and delivery quality throughout the project.',
        ]);
    }

    private function attachSeedFile($attachable, string $fileName, string $contents): void
    {
        $path = 'seed/'.$fileName;

        Storage::disk('public')->put($path, $contents);

        $attachable->attachments()->create([
            'disk' => 'public',
            'path' => $path,
            'original_name' => $fileName,
            'mime_type' => 'text/plain',
            'size' => strlen($contents),
        ]);
    }
}
