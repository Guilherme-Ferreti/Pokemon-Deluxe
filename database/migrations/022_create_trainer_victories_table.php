<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Shared\Models\Trainer;
use Shared\Models\User;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainer_victories', function (Blueprint $table): void {
            $table->uuid('id')->primary();

            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(Trainer::class)->constrained()->cascadeOnDelete();

            $table->unsignedInteger('wins')->default(0);
            $table->timestamp('first_won_at');

            $table->unique(['user_id', 'trainer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trainer_victories');
    }
};
