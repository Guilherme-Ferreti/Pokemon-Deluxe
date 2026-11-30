<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Shared\Enums\CatchSource;
use Shared\Models\Pokemon;
use Shared\Models\Species;
use Shared\Models\User;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('capture_feed_entries', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Pokemon::class)->nullable()->constrained()->nullOnDelete();
            $table->foreignIdFor(Species::class)->constrained()->cascadeOnDelete();

            $table->unsignedInteger('level');
            $table->boolean('is_shiny');
            $table->enum('source', Arr::pluck(CatchSource::cases(), 'value'));

            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('capture_feed_entries');
    }
};
