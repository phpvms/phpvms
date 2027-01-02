<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Contracts\Factory;
use App\Models\File;
use App\Models\Journal;
use App\Models\Purchase;
use App\Models\User;

/**
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    protected $model = Purchase::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'    => User::factory(),
            'item_type'  => File::class,
            'item_id'    => File::factory(),
            'item_name'  => fake()->text(20),
            'amount'     => 1000,
            'currency'   => 'USD',
            'journal_id' => Journal::factory(),
        ];
    }
}
