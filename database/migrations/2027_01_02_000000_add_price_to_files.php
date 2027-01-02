<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    /**
     * What a pilot pays for the file, in the currency's subunit. Null is free.
     */
    public function up(): void
    {
        Schema::table('files', function (Blueprint $table): void {
            $table->unsignedBigInteger('price')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('files', function (Blueprint $table): void {
            $table->dropColumn('price');
        });
    }
};
