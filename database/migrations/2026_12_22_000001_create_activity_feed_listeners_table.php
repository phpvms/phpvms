<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The on/off switch per feed key. A key with no row is on.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('activity_feed_listeners', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100)->unique();
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_feed_listeners');
    }
};
