<?php

declare(strict_types=1);

namespace App\Features\Addons\Support;

use Throwable;
use Version\Version;

/**
 * Semver comparison for deciding whether a registry update of a bundled addon
 * keeps loading, or the bundled copy a release ships takes over again.
 *
 * Core cannot use the addon manager's `CompatibilityEvaluator`, which does the
 * same job for the catalog UI: design decision 1 requires core to install and
 * update modules — including the manager — even when the manager is broken, so
 * core must not depend on module classes. `nikolaposa/version` is a root
 * composer dependency, so the library itself is fair game.
 *
 * Stateless and Octane-safe.
 */
final class AddonVersions
{
    /**
     * True when $candidate is a strictly newer semver than $current.
     *
     * Fails closed whenever either side is not a clean numeric version — null,
     * empty, "dev-main", "999.invalid". Both have to parse for the comparison
     * to mean anything, and every caller reads "cannot compare" as "not newer".
     */
    public static function isNewer(?string $candidate, ?string $current): bool
    {
        if ($candidate === null || $current === null) {
            return false;
        }

        $candidateCore = self::normalise($candidate);
        $currentCore = self::normalise($current);

        if ($candidateCore === null || $currentCore === null) {
            return false;
        }

        try {
            return Version::fromString($candidateCore)
                ->isGreaterThan(Version::fromString($currentCore));
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * True when $candidate comes before $current. A pre-release comes before its
     * release, and two pre-releases sort by name and number. False when either
     * side is not a version.
     */
    public static function isOlder(?string $candidate, ?string $current): bool
    {
        $candidateCore = self::normalise($candidate ?? '');
        $currentCore = self::normalise($current ?? '');

        if ($candidateCore === null || $currentCore === null) {
            return false;
        }

        if ($candidateCore !== $currentCore) {
            return version_compare($candidateCore, $currentCore, '<');
        }

        // Not version_compare(): it ranks "preview" above the release.
        $candidatePre = self::preRelease((string) $candidate);
        $currentPre = self::preRelease((string) $current);

        return $candidatePre !== '' && ($currentPre === '' || strnatcasecmp($candidatePre, $currentPre) < 0);
    }

    private static function preRelease(string $version): string
    {
        return explode('-', explode('+', trim($version))[0], 2)[1] ?? '';
    }

    /**
     * Normalise a version to `major.minor.patch`, or null when it is not a
     * version at all.
     *
     * Accepts a leading "v", a partial version ("1.2" becomes "1.2.0") and a
     * build/prerelease suffix, which is stripped — so 2.0.0-rc1 and 2.0.0
     * compare equal and neither is newer.
     *
     * Rejects anything whose components are not purely digits, rather than
     * casting them. A naive (int) cast turns "999.invalid" into "999.0.0",
     * which would then supersede a real 1.0.0: junk must never win a
     * comparison that decides which code loads.
     */
    private static function normalise(string $version): ?string
    {
        $core = preg_split('/[-+]/', ltrim(trim($version), 'vV'))[0] ?? '';

        if ($core === '') {
            return null;
        }

        $parts = explode('.', $core);

        if (count($parts) > 3) {
            return null;
        }

        foreach ($parts as $part) {
            if (preg_match('/^\d+$/', $part) !== 1) {
                return null;
            }
        }

        return implode('.', array_map(
            static fn (string $part): int => (int) $part,
            array_pad($parts, 3, '0'),
        ));
    }
}
