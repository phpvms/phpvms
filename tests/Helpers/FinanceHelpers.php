<?php

declare(strict_types=1);

use App\Models\Journal;
use Database\Factories\JournalTransactionsFactory;

/**
 * Post a journal transaction the way JournalService does: the side that was
 * not posted is NULL, not 0.
 *
 * @param array<string, mixed> $attributes
 */
function financeTx(Journal $journal, array $attributes = []): void
{
    JournalTransactionsFactory::new()->create($attributes + [
        'journal_id' => $journal->id,
        'credit'     => null,
        'debit'      => null,
        'currency'   => 'USD',
        'post_date'  => now()->toDateString(),
    ]);
}
