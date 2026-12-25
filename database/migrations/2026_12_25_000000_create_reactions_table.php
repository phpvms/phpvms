<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Emoji reactions on PIREPs, earned awards, feed entries and pilot comments.
 * `reaction` is an ASCII key, so no collation treats two emoji as equal.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('reactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->string('reactable_type', 191);
            $table->string('reactable_id', 36);
            $table->string('reaction', 32);
            $table->timestamps();

            $table->unique(['user_id', 'reactable_type', 'reactable_id', 'reaction'], 'reactions_one_per_pilot');
            $table->index(['reactable_type', 'reactable_id']);

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reactions');
    }
};
