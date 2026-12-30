<?php

declare(strict_types=1);

namespace App\Features\Telemetry\Actions;

use App\Models\User;
use App\Services\VersionService;
use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Tells phpvms which versions a site runs: after an install, after each new version and about twice a month.
 * Never throws: telemetry must not fail an install, update or cron run.
 */
final readonly class SendTelemetry
{
    private const string SITE_ID = 'telemetry.site_id';

    private const string SENT_VERSION = 'telemetry.version';

    private const string SENT_AT = 'telemetry.sent_at';

    public function __construct(private VersionService $versions) {}

    /**
     * The setup wizard passes $install; the scheduled check sends an update or a ping.
     */
    public function handle(bool $install = false): void
    {
        try {
            if (!app()->isProduction() || !setting('general.telemetry', false)) {
                return;
            }

            $version = Str::before($this->versions->getCurrentVersion(), '+');

            // Cron also runs during an install and before the wizard is done.
            if (!$install && (!setting('general.setup_completed', false) || !User::withTrashed()->exists())) {
                return;
            }

            // No version sent yet is an upgraded phpvms 7 or an existing site: an update too.
            $event = match (true) {
                $install                                     => 'install',
                $this->read(self::SENT_VERSION) !== $version => 'update',
                default                                      => 'ping',
            };

            $siteId = $this->read(self::SITE_ID);

            if ($siteId === null) {
                $siteId = (string) Str::uuid();
                $this->write(self::SITE_ID, $siteId);
            }

            if ($event === 'ping' && !$this->pingDue($siteId)) {
                return;
            }

            $database = DB::connection();

            // "11.4.2-MariaDB-log" and "17.2 (Debian 17.2-1)" carry more than the number.
            preg_match('/\d+(\.\d+){1,3}/', $database->getServerVersion(), $databaseVersion);

            // Stored before sending: there is no retry.
            $this->write(self::SENT_VERSION, $version);
            $this->write(self::SENT_AT, now()->toIso8601String());

            Http::connectTimeout(2)->timeout(5)->post(config('phpvms.api_url').'/v1/telemetry', [
                'site_id'    => $siteId,
                'event'      => $event,
                'version'    => $version,
                'php'        => PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.'.'.PHP_RELEASE_VERSION,
                'db_type'    => $database instanceof MySqlConnection && $database->isMaria() ? 'mariadb' : $database->getDriverName(),
                'db_version' => $databaseVersion[0] ?? '',
            ]);
        } catch (Throwable $throwable) {
            Log::debug('Telemetry was not sent: '.$throwable->getMessage());
        }
    }

    // Each site has its own minute of the day, so sites on one server do not all send at once.
    private function pingDue(string $siteId): bool
    {
        $slot = today()->addMinutes(crc32($siteId) % 1440);
        $last = $this->read(self::SENT_AT);

        return now()->gte($slot) && ($last === null || Date::parse($last)->startOfMinute()->lte($slot->subDays(14)));
    }

    // The database, not kvp(): that helper keeps its values in a file under storage.
    private function read(string $key): ?string
    {
        return DB::table('kvp')->where('key', $key)->value('value');
    }

    private function write(string $key, string $value): void
    {
        DB::table('kvp')->updateOrInsert(['key' => $key], ['value' => $value]);
    }
}
