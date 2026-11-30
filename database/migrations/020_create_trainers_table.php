<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Shared\Enums\PokemonType;
use Shared\Enums\Region;
use Shared\Enums\TrainerCategory;
use Shared\Enums\TrainerRole;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainers', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->string('slug')->unique();

            $table->string('name');
            $table->string('trainer_class');
            $table->string('sprite')->nullable();
            $table->enum('role', Arr::pluck(TrainerRole::cases(), 'value'));
            $table->enum('category', Arr::pluck(TrainerCategory::cases(), 'value'))->nullable();
            $table->enum('region', Arr::pluck(Region::cases(), 'value'))->nullable();
            $table->string('badge_name')->nullable();
            $table->enum('gym_type', Arr::pluck(PokemonType::cases(), 'value'))->nullable();
            $table->unsignedTinyInteger('position')->default(0);
            $table->unsignedInteger('payout');

            $table->index(['role', 'region', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trainers');
    }
};
