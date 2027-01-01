<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Remembers that a draft or scheduled news item still has to be announced when
 * it goes live. False for existing rows, so an upgrade announces nothing.
 */
return new class() extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('news') || Schema::hasColumn('news', 'notify_on_publish')) {
            return;
        }

        Schema::table('news', function (Blueprint $table): void {
            $table->boolean('notify_on_publish')->default(false)->after('published_at');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('news') || !Schema::hasColumn('news', 'notify_on_publish')) {
            return;
        }

        Schema::table('news', function (Blueprint $table): void {
            $table->dropColumn('notify_on_publish');
        });
    }
};
