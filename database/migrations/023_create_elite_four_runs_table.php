<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Shared\Enums\EliteFourRunStatus;
use Shared\Enums\Region;
use Shared\Models\Battle;
use Shared\Models\User;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('elite_four_runs', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Battle::class)->nullable()->constrained()->nullOnDelete();

            $table->enum('region', Arr::pluck(Region::cases(), 'value'));
            $table->unsignedTinyInteger('stage')->default(1);
            $table->enum('status', Arr::pluck(EliteFourRunStatus::cases(), 'value'));
            $table->unsignedInteger('champion_prize')->default(0);

            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('elite_four_runs');
    }
};
