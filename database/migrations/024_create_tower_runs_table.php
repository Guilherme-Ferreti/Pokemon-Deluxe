<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Shared\Enums\TowerRunStatus;
use Shared\Models\Battle;
use Shared\Models\User;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tower_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Battle::class)->nullable()->constrained()->nullOnDelete();

            $table->enum('status', Arr::pluck(TowerRunStatus::cases(), 'value'));
            $table->unsignedInteger('floor')->default(1);
            $table->json('team');
            $table->unsignedInteger('battle_points_earned')->default(0);

            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tower_runs');
    }
};
