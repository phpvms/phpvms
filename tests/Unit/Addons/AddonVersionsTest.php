<?php

declare(strict_types=1);

use App\Features\Addons\Support\AddonVersions;

it('treats only a comparable, strictly greater version as newer', function (?string $candidate, ?string $current, bool $newer): void {
    expect(AddonVersions::isNewer($candidate, $current))->toBe($newer);
})->with([
    'greater'            => ['1.1.0', '1.0.0', true],
    'short form tie'     => ['1.2', '1.2.0', false],
    'prerelease tie'     => ['2.0.0', '2.0.0-rc1', false],
    'junk candidate'     => ['999.invalid', '1.0.0', false],
    'not a version'      => ['dev-main', '1.0.0', false],
    'no current version' => ['1.0.0', null, false],
]);
