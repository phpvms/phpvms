<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('pireps', function (Blueprint $table): void {
            $table->boolean('needs_review')->default(false)->after('state');
            $table->text('review_reason')->nullable()->after('needs_review');
        });
    }

    public function down(): void
    {
        Schema::table('pireps', function (Blueprint $table): void {
            $table->dropColumn(['needs_review', 'review_reason']);
        });
    }
};
