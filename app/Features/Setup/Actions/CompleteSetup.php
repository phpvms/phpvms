<?php

declare(strict_types=1);

namespace App\Features\Setup\Actions;

use App\Features\Setup\Support\SetupLock;
use App\Features\Telemetry\Actions\SendTelemetry;
use App\Models\Airline;
use App\Models\User;
use App\Services\AirlineService;
use App\Services\SettingService;
use App\Settings\GeneralSettings;
use App\Support\Settings\SettingsCacheRefresher;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Saves the setup wizard in one transaction: the first airline (or the changes to
 * the one the admin already has), the admin's airline, the settings chosen in the wizard, and the setup_completed flag.
 * A failure in any part keeps nothing, so the gate stays closed.
 * Returns null when another request already completed setup.
 */
final readonly class CompleteSetup
{
    public function __construct(
        private AirlineService $airlines,
        private SettingService $settings,
        private SettingsCacheRefresher $refresher,
        private SetupLock $lock,
        private SendTelemetry $telemetry,
    ) {}

    /**
     * @param array{icao: string, name: string, country: string} $airline
     * @param array<string, mixed>                               $settings keyed by `group.name`
     */
    public function handle(User $user, array $airline, array $settings = []): ?Airline
    {
        // A file lock, so two tabs submitting at once cannot both create an airline.
        if (!$this->lock->acquire(5)) {
            throw new RuntimeException(__('installer.setup_wizard.busy'));
        }

        try {
            // Another process may have completed setup since this one cached the flag.
            $this->refresher->refresh(app(GeneralSettings::class));

            if (setting('general.setup_completed', true)) {
                return null;
            }

            $created = $this->complete($user, $airline, $settings);
        } finally {
            $this->lock->release();
        }

        // After the save, so the choice made in the wizard counts.
        $this->telemetry->handle(install: true);

        return $created;
    }

    /**
     * @param array{icao: string, name: string, country: string} $airline
     * @param array<string, mixed>                               $settings
     */
    private function complete(User $user, array $airline, array $settings): Airline
    {
        try {
            return $this->save($user, $airline, $settings);
        } catch (Throwable $throwable) {
            // The settings caches were written before the rollback.
            $this->refresher->refreshAll();

            throw $throwable;
        }
    }

    /**
     * @param array{icao: string, name: string, country: string} $airline
     * @param array<string, mixed>                               $settings
     */
    private function save(User $user, array $airline, array $settings): Airline
    {
        return DB::transaction(function () use ($user, $airline, $settings): Airline {
            // phpvms:create-admin may have made it already.
            $created = $user->airline;

            if ($created instanceof Airline) {
                $created->update($airline);
            } else {
                $created = $this->airlines->createAirline($airline);
            }

            $user->airline_id = $created->id;
            $user->save();

            $this->settings->storeMany($settings, skipNull: false);

            // Last: the gate only opens once everything above is saved.
            $this->settings->store('general.setup_completed', true);

            return $created;
        });
    }
}
