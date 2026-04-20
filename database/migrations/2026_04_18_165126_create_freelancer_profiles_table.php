<?php

use App\Enums\AvailabilityStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('freelancer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('bio');
            $table->decimal('hourly_rate', 10, 2);
            $table->string('avatar_path')->nullable();
            $table->string('phone')->unique();
            $table->enum('availability_status', array_map(static fn (AvailabilityStatus $status): string => $status->value, AvailabilityStatus::cases()));
            $table->json('portfolio_links')->nullable();
            $table->json('skills_summary')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('freelancer_profiles');
    }
};
