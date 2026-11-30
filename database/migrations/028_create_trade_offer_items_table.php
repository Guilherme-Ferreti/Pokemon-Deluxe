<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Shared\Enums\InventoryItemType;
use Shared\Models\TradeOffer;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_offer_items', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignIdFor(TradeOffer::class)->constrained()->cascadeOnDelete();

            $table->enum('item_type', Arr::pluck(InventoryItemType::cases(), 'value'));
            $table->uuid('item_id');
            $table->unsignedInteger('quantity');

            $table->unique(['trade_offer_id', 'item_type', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_offer_items');
    }
};
