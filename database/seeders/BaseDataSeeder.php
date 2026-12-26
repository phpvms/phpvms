<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\FareType;
use App\Models\Fare;
use App\Models\Kvp;
use App\Models\Rank;
use App\Models\SimBriefAirframe;
use App\Models\SimBriefLayout;
use App\Models\Typerating;
use App\Services\SimBriefService;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BaseDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->groups() as $group) {
            $group();
        }
    }

    /**
     * Seed groups in run order, so callers can wrap each in its own transaction.
     *
     * @return array<string, Closure(): void>
     */
    public function groups(): array
    {
        return [
            'ranks'              => $this->createInitialRanks(...),
            'fares'              => $this->createInitialFares(...),
            'type ratings'       => $this->createInitialTypeRatings(...),
            'simbrief airframes' => $this->createInitialSimBriefAirframes(...),
            'simbrief layouts'   => $this->createInitialSimBriefLayouts(...),
        ];
    }

    public function createInitialTypeRatings(): void
    {
        if ($this->isSeeded('typeratings') || Typerating::query()->exists()) {
            return;
        }

        $typeRatings = [
            'BD500'   => 'Airbus A220',
            'A-300'   => 'Airbus A300',
            'A-310'   => 'Airbus A310 / A300-600',
            'A-320'   => 'Airbus A320 family',
            'A-330'   => 'Airbus A330',
            'A-340'   => 'Airbus A340',
            'A-350'   => 'Airbus A350',
            'A-380'   => 'Airbus A380',
            'ATR-42'  => 'ATR 42',
            'ATR-72'  => 'ATR 72',
            'BAE-146' => 'BAe 146',
            'B-737'   => 'Boeing 737',
            'B-747'   => 'Boeing 747 classic',
            'B-747-4' => 'Boeing 747-400 / 747-8',
            'B-757'   => 'Boeing 757',
            'B-767'   => 'Boeing 767',
            'B-777'   => 'Boeing 777',
            'B-787'   => 'Boeing 787',
            'CL-65'   => 'Bombardier CRJ',
            'DHC-8'   => 'De Havilland Dash 8',
            'EMB-145' => 'Embraer ERJ 135 / 145',
            'ERJ-170' => 'Embraer E170 / E175',
            'ERJ-190' => 'Embraer E190 / E195',
            'FK-100'  => 'Fokker 70 / 100',
            'SF-340'  => 'Saab 340',
        ];

        foreach ($typeRatings as $type => $name) {
            Typerating::query()->create(['type' => $type, 'name' => $name]);
        }

        $this->setSeeded('typeratings');
    }

    public function createInitialSimBriefAirframes(): void
    {
        if ($this->isSeeded('simbrief_airframes') || SimBriefAirframe::query()->exists()) {
            return;
        }

        // The airframe table is otherwise empty until the weekly SimBrief cron runs.
        $data = json_decode((string) file_get_contents(database_path('seeders/data/simbrief_airframes.json')), true);
        app(SimBriefService::class)->importAircraftAndAirframes($data);

        $this->setSeeded('simbrief_airframes');
    }

    public function createInitialSimBriefLayouts(): void
    {
        if ($this->isSeeded('simbrief_layouts') || SimBriefLayout::query()->exists()) {
            return;
        }

        $data = json_decode((string) file_get_contents(database_path('seeders/data/simbrief_layouts.json')), true);
        app(SimBriefService::class)->importBriefingLayouts($data);

        $this->setSeeded('simbrief_layouts');
    }

    public function createInitialFares(): void
    {
        if ($this->isSeeded('fares') || Fare::withTrashed()->exists()) {
            return;
        }

        /**
         * Ids are explicit, not auto-increment. The demo fixture joins to these
         * rows by id — `subfleet_fare.fare_id` and `pirep_fares.fare_id` in
         * sample.yml — and auto-increment cannot promise the first fare gets id
         * 1. MySQL leaves AUTO_INCREMENT where it was when a transaction rolls
         * back, so under a rolled-back test suite these rows land wherever the
         * counter happens to have reached.
         *
         * @var array<int, array{string, string}>
         */
        $fares = [
            1  => ['Y', 'Economy Flexi'],
            2  => ['J', 'Business Flexi'],
            3  => ['F', 'First'],
            4  => ['V', 'Economy Lite'],
            5  => ['Q', 'Economy Value'],
            6  => ['M', 'Economy Standard'],
            7  => ['R', 'Premium Economy Lite'],
            8  => ['P', 'Premium Economy Standard'],
            9  => ['S', 'Premium Economy Flexi'],
            10 => ['D', 'Business Lite'],
            11 => ['U', 'Business Standard'],
        ];

        foreach ($fares as $id => [$code, $name]) {
            Fare::query()->create([
                'id'   => $id,
                'code' => $code,
                'name' => $name,
                'type' => FareType::PASSENGER,
            ]);
        }

        $this->syncIdentitySequence('fares');
        $this->setSeeded('fares');
    }

    /**
     * Move PostgreSQL's identity sequence past rows inserted with explicit ids.
     *
     * An explicit id never advances the sequence, so without this the next
     * fare an operator creates is handed id 1 and collides. MySQL and SQLite
     * track the high-water mark themselves and need nothing.
     */
    private function syncIdentitySequence(string $table, string $idColumn = 'id'): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $qualified = DB::getTablePrefix().$table;
        $sequence = DB::scalar('SELECT pg_get_serial_sequence(?, ?)', [$qualified, $idColumn]);

        if ($sequence === null) {
            return;
        }

        DB::statement(sprintf(
            "SELECT setval('%s', COALESCE(MAX(%s), 1), MAX(%s) IS NOT NULL) FROM %s",
            $sequence,
            $idColumn,
            $idColumn,
            $qualified
        ));
    }

    /**
     * Check if a specific key has been seeded
     */
    private function isSeeded(string $key): bool
    {
        $key .= '_seeded';

        return Kvp::where('key', $key)->exists();
    }

    /**
     * Mark a specific key as seeded
     */
    private function setSeeded(string $key): void
    {
        $key .= '_seeded';
        Kvp::updateOrCreate(['key' => $key], ['value' => Carbon::now('UTC')->toDateTimeString()]);
    }

    /**
     * Create initial ranks if they don't exist
     */
    public function createInitialRanks(): void
    {
        // Seems like they added ranks, so we don't need to do anything
        // This is mainly a check for updates
        if ($this->isSeeded('ranks') || Rank::count() > 1) {
            return;
        }

        Rank::firstOrCreate(
            ['id' => 1],
            [
                'name'                 => 'New Pilot',
                'hours'                => 0,
                'acars_base_pay_rate'  => 50,
                'manual_base_pay_rate' => 25,
            ],
        );

        $this->setSeeded('ranks');
    }
}
