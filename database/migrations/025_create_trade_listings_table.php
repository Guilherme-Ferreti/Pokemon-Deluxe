<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Shared\Enums\ListingStatus;
use Shared\Models\Pokemon;
use Shared\Models\User;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_listings', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Pokemon::class)->constrained()->cascadeOnDelete();

            $table->string('looking_for', (int) config('game.trading.looking_for_max_length'))->nullable();
            $table->enum('status', Arr::pluck(ListingStatus::cases(), 'value'));
            $table->unsignedInteger('fee');
            $table->timestamp('expires_at');
            $table->timestamp('traded_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'expires_at']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_listings');
    }
};
