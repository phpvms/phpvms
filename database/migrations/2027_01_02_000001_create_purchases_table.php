<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What pilots bought from their balance. An item can be any Purchasable model.
 *
 * No foreign keys, like the other tables. The item and the airline can go away
 * while the purchase stays.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->string('item_type', 100);
            $table->string('item_id', 36);
            $table->string('item_name');
            $table->unsignedBigInteger('amount');
            $table->string('currency', 5);
            $table->unsignedInteger('journal_id');
            $table->unsignedInteger('airline_journal_id')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'item_type', 'item_id']);
            $table->index(['item_type', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
