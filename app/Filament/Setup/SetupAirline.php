<?php

declare(strict_types=1);

namespace App\Filament\Setup;

use App\Filament\Setup\Concerns\UsesSetupLayout;
use Filament\Facades\Filament;
use Filament\Pages\SimplePage;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Override;

/**
 * The first-start wizard. The dashboard sends an admin here until setup is done.
 *
 * @property-read Schema $form
 */
class SetupAirline extends SimplePage
{
    use UsesSetupLayout;

    protected static ?string $slug = 'setup';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function getUrl(): string
    {
        return route(Filament::getPanel('admin')->generateRouteName('setup'));
    }

    public function mount(): void
    {
        abort_unless(OnboardingWizard::canSave(), 403);

        if (setting('general.setup_completed', true)) {
            $this->redirect(Filament::getUrl());

            return;
        }

        $this->form->fill(OnboardingWizard::fill());
    }

    public function save(): void
    {
        if (OnboardingWizard::complete($this->form->getState())) {
            $this->redirect(Filament::getUrl());
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Wizard::make(OnboardingWizard::steps())
                    // The setup card is the frame.
                    ->contained(false)
                    ->submitAction(new HtmlString(Blade::render(
                        '<x-filament::button type="submit">{{ $label }}</x-filament::button>',
                        ['label' => __('installer.setup_wizard.save')],
                    ))),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save'),
        ]);
    }

    #[Override]
    public function getTitle(): string|Htmlable
    {
        return __('installer.setup_wizard.title');
    }

    /** Room for the five step names. */
    public function getCardWidth(): string
    {
        return 'max-w-4xl';
    }

    public function getIntro(): string
    {
        return __('installer.setup_wizard.intro');
    }
}
