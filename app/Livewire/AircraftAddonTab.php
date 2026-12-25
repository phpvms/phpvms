<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Filament\Resources\Subfleets\Resources\Aircraft\AircraftResource;
use App\Models\Aircraft;
use App\Support\AircraftView\AircraftViewTabRegistry;
use Filament\Support\Concerns\CanBeLazyLoaded;
use Illuminate\Contracts\View\View;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

/**
 * The panel of one addon tab on the aircraft edit page. Lazy, like the relation
 * managers beside it, and it has to be: a Livewire component inside an addon view
 * would otherwise render before the page and take over its layout, and a throwing
 * view would flush the page's Blade stacks.
 */
#[Lazy]
class AircraftAddonTab extends Component
{
    use CanBeLazyLoaded;

    #[Locked]
    public Aircraft $aircraft;

    #[Locked]
    public string $tab;

    public function render(): View
    {
        return view('livewire.aircraft-addon-tab', ['panel' => $this->panel()]);
    }

    private function panel(): HtmlString
    {
        try {
            $tab = array_column(app(AircraftViewTabRegistry::class)->ordered(), null, 'id')[$this->tab];

            // Asked again: this is its own request, and permissions can be lost after the page has loaded.
            if (!AircraftResource::canEdit($this->aircraft) || isset($tab['visible']) && !$tab['visible']($this->aircraft)) {
                return new HtmlString();
            }

            return new HtmlString(view($tab['view'], ['aircraft' => $this->aircraft])->render());
        } catch (Throwable $throwable) {
            report($throwable);

            return new HtmlString('<div class="panel__body panel__body--centred"><p class="text-ink-3 text-sm">'
                .e(__('filament.extension_tab_error'))
                .'</p></div>');
        }
    }
}
