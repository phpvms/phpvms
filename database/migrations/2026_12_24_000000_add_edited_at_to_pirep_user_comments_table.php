<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the author last changed the text. `updated_at` cannot say that: it also
 * moves when staff hide a comment.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('pirep_user_comments', function (Blueprint $table): void {
            $table->timestamp('edited_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pirep_user_comments', function (Blueprint $table): void {
            $table->dropColumn('edited_at');
        });
    }
};
