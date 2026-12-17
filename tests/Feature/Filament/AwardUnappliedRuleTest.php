<?php

declare(strict_types=1);

use App\Models\Award;
use App\Services\Awards\AwardExport;
use App\Services\Awards\AwardRunService;
use App\Services\Awards\CriteriaCompilationFailed;

/*
 * Well-shaped rules the query builder still skips: an unknown operator, or
 * settings that fail the operator's validation. Skipped, the rule leaves an
 * unfiltered users query -- a grant to every user.
 */
it('fails closed on a rule that applies no filter', function (array $tree): void {
    expect(fn () => AwardRunService::assertCompiles(new Award(['trigger' => 'user']), $tree))
        ->toThrow(CriteriaCompilationFailed::class);

    $json = json_encode(['name' => 'Imported', 'trigger' => 'user', 'conditions' => $tree], JSON_THROW_ON_ERROR);
    expect(fn (): Award => AwardExport::fromJson($json))->toThrow(InvalidArgumentException::class);
    expect(Award::where('name', 'Imported')->exists())->toBeFalse();
})->with([
    'unknown operator' => [['r1' => ['type' => 'flights', 'data' => ['operator' => 'bogus', 'settings' => []]]]],
    'invalid settings' => [['r1' => ['type' => 'flights', 'data' => ['operator' => 'isMin', 'settings' => []]]]],
]);
