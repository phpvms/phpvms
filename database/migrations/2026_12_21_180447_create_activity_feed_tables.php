<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The stored activity feed.
 *
 * `subject_type` holds the feed's own short names (FeedEntry::TYPES).
 * `subject_id` is a string because feed subjects mix integer keys (users,
 * user_awards, bids) with string keys (pireps). The unique key makes every
 * listener idempotent: an event delivered twice is written once, while
 * `occurrence` lets one event repeat on the same subject ('' = once per
 * subject). The table keeps the connection's default charset and has no
 * string foreign key.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('activity_feed', function (Blueprint $table): void {
            $table->id();
            $table->string('listener', 100);
            $table->unsignedInteger('user_id');
            $table->string('subject_type', 191);
            $table->string('subject_id', 36);
            $table->string('occurrence', 64)->default('');
            $table->json('data')->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            $table->unique(['listener', 'subject_type', 'subject_id', 'occurrence']);
            $table->index('created_at');
            $table->index(['user_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_feed');
    }
};
