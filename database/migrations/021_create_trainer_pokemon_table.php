<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Shared\Enums\PokemonGender;
use Shared\Models\Species;
use Shared\Models\Trainer;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainer_pokemon', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignIdFor(Trainer::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Species::class)->constrained();

            $table->unsignedTinyInteger('level');
            $table->unsignedTinyInteger('boost')->default(0);
            $table->boolean('is_shiny')->default(false);
            $table->enum('gender', Arr::pluck(PokemonGender::cases(), 'value'));
            $table->json('move_slugs');
            $table->unsignedTinyInteger('position');

            $table->unique(['trainer_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trainer_pokemon');
    }
};
