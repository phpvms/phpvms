<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    /** `expenses`.`amount` is money, so it takes cents. Every unsigned integer fits. */
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->decimal('amount', 12, 2)->unsigned()->change();
        });
    }

    /** Back to unsigned integer. Restores the schema, not the cents. */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->unsignedInteger('amount')->change();
        });
    }
};
