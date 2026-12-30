<?php

declare(strict_types=1);

namespace App\Features\AdminTabs\Livewire;

use App\Features\AdminTabs\AdminTabs;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Support\Concerns\CanBeLazyLoaded;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The panel of one addon tab. Lazy, like the relation managers beside it, and it
 * has to be: a Livewire component inside an addon view would otherwise render
 * before the page and take over its layout.
 */
#[Lazy]
class AddonTabPanel extends Component
{
    use CanBeLazyLoaded;

    #[Locked]
    public string $page;

    #[Locked]
    public ?Model $record = null;

    #[Locked]
    public string $tab;

    public function render(): View
    {
        return view('livewire.admin-addon-tab', ['panel' => $this->panel()]);
    }

    private function panel(): HtmlString
    {
        $tab = AdminTabs::for($this->page, $this->record)[$this->tab] ?? null;

        // Asked again: this is its own request, and permissions can be lost after the page has loaded.
        $allowed = match (true) {
            $this->record instanceof Model => $this->page::getResource()::canEdit($this->record),
            // A resource page's own canAccess() does not ask its resource.
            is_subclass_of($this->page, ResourcePage::class) => $this->page::getResource()::canAccess(),
            default                                          => $this->page::canAccess(),
        };

        return $tab !== null && $allowed ? AdminTabs::render($tab) : new HtmlString();
    }
}
