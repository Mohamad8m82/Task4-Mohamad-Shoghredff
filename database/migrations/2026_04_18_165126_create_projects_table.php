<?php

use App\Enums\ProjectBudgetType;
use App\Enums\ProjectStatus;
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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description');
            $table->enum('budget_type', array_map(static fn (ProjectBudgetType $type): string => $type->value, ProjectBudgetType::cases()));
            $table->decimal('fixed_budget', 10, 2)->nullable();
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->date('deadline_at');
            $table->enum('status', array_map(static fn (ProjectStatus $status): string => $status->value, ProjectStatus::cases()))
                ->default(ProjectStatus::OPEN->value);
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['client_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
