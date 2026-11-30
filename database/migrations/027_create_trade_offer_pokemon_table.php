<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Shared\Models\Pokemon;
use Shared\Models\TradeOffer;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_offer_pokemon', function (Blueprint $table): void {
            $table->foreignIdFor(TradeOffer::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Pokemon::class)->constrained()->cascadeOnDelete();

            $table->unique(['trade_offer_id', 'pokemon_id']);
            $table->index('pokemon_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_offer_pokemon');
    }
};
