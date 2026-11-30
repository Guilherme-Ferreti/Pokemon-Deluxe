<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Shared\Enums\OfferStatus;
use Shared\Models\TradeListing;
use Shared\Models\User;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_offers', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignIdFor(TradeListing::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();

            $table->enum('status', Arr::pluck(OfferStatus::cases(), 'value'));

            $table->timestamps();

            $table->index(['trade_listing_id', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_offers');
    }
};
