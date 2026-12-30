<?php

declare(strict_types=1);

namespace App\Filament\Resources\Subfleets\Resources\Aircraft\Pages;

use App\Features\Aircraft\Actions\AirframeWeights;
use App\Filament\Concerns\ReversePrimaryButtons;
use App\Filament\Resources\Subfleets\Resources\Aircraft\AircraftResource;
use App\Models\SimBriefAircraft;
use Filament\Resources\Pages\CreateRecord;
use Override;

class CreateAircraft extends CreateRecord
{
    use ReversePrimaryButtons;

    protected static string $resource = AircraftResource::class;

    #[Override]
    protected function getFormActions(): array
    {
        return $this->reversePrimaryButtons(parent::getFormActions());
    }

    /** Also runs for "Create & create another". */
    protected function afterFill(): void
    {
        $icao = SimBriefAircraft::where('icao', SimBriefAircraft::typeCode($this->getParentRecord()?->type))->value('icao');

        if ($icao !== null) {
            $this->data = [...$this->data, 'icao' => $icao, ...app(AirframeWeights::class)->handle($icao)];
        }
    }
}
