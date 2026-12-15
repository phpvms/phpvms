<?php

declare(strict_types=1);

use App\Features\Themes\ThemeFields;
use App\Features\Themes\ThemeOptions;
use App\Livewire\Filament\GlobalSlotList;
use App\Models\GlobalSlot;
use App\Models\Permission;
use App\Models\ThemeSetting;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\CodeEditor;
use Filament\Support\Colors\Color;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Facades\Blade;
use Illuminate\Validation\ValidationException;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    app(ThemeOptions::class)->register('airside', fn (): array => [
        CodeEditor::make('custom_css')->default('')->meta('emit', 'css'),
        CodeEditor::make('head_insert')->default('')->meta('emit', 'head'),
        CodeEditor::make('footer_insert')->default('')->meta('emit', 'footer'),
    ]);
    Theme::set('airside');
});

/**
 * @return array<string, array<string, mixed>>
 */
function outputSchemes(): array
{
    return [
        'one' => ['name' => 'One', 'category' => 'Alpha', 'primary' => 'green', 'secondary' => 'lime', 'surface' => 'slate'],
        'two' => ['name' => 'Two', 'category' => 'Alpha', 'primary' => 'red', 'secondary' => 'lime', 'surface' => 'slate'],
    ];
}

function renderHead(): string
{
    return Blade::render('<x-theme-head />');
}

function renderFooter(): string
{
    return Blade::render('<x-theme-footer />');
}

it('refuses a row with an undeclared slot and stores nothing', function (): void {
    try {
        GlobalSlot::factory()->create(['slot' => 'sidebar']);
        $this->fail('The save was not refused.');
    } catch (ValidationException $validationException) {
        expect($validationException->errors())->toHaveKey('slot');
    }

    expect(GlobalSlot::query()->count())->toBe(0);
});

it('does not emit a disabled row but keeps it', function (): void {
    GlobalSlot::factory()->footer()->disabled()->create(['value' => '<i>off</i>']);

    expect(renderFooter())->not->toContain('<i>off</i>')
        ->and(GlobalSlot::query()->count())->toBe(1);
});

it('emits rows in their new order after a re-order', function (): void {
    $a = GlobalSlot::factory()->css()->create(['value' => '.row-a{}', 'order' => 1]);
    $b = GlobalSlot::factory()->css()->create(['value' => '.row-b{}', 'order' => 2]);

    expect(strpos(renderHead(), '.row-a'))->toBeLessThan(strpos(renderHead(), '.row-b'));

    $b->update(['order' => 0]);

    $head = renderHead();
    expect(strpos($head, '.row-b'))->toBeLessThan(strpos($head, '.row-a'));
});

it('emits a global css row after the theme css field', function (): void {
    GlobalSlot::factory()->css()->create(['value' => '.global-rule{}']);
    app(ThemeFields::class)->set('airside', 'custom_css', '.theme-rule{}');

    $head = renderHead();

    expect(strpos($head, '.theme-rule'))->toBeLessThan(strpos($head, '.global-rule'));
});

it('keeps a css row from closing the style tag', function (): void {
    GlobalSlot::factory()->css()->create(['value' => '</style><script>alert(1)</script>']);

    $head = renderHead();

    expect(substr_count(strtolower($head), '</style'))->toBe(1)
        ->and($head)->not->toContain('</style><script>')
        ->and(strpos($head, 'alert(1)'))->toBeLessThan(strpos($head, '</style>'));
});

it('shows an edited row on the next render', function (): void {
    $row = GlobalSlot::factory()->create(['value' => '<meta name="old">']);

    expect(renderHead())->toContain('<meta name="old">');

    $row->update(['value' => '<meta name="new">']);

    expect(renderHead())->toContain('<meta name="new">')->not->toContain('<meta name="old">');
});

it('shows a saved theme css field on the next render', function (): void {
    $fields = app(ThemeFields::class);
    $fields->set('airside', 'custom_css', '.first{}');

    expect(renderHead())->toContain('.first{}');

    $fields->set('airside', 'custom_css', '.second{}');

    expect(renderHead())->toContain('.second{}')->not->toContain('.first{}');

    $fields->reset('airside', 'custom_css');

    expect(renderHead())->not->toContain('.second{}');
});

it('shows a theme setting changed directly on the model on the next render', function (): void {
    app(ThemeFields::class)->set('airside', 'custom_css', '.first{}');

    expect(renderHead())->toContain('.first{}');

    ThemeSetting::query()->where('name', 'custom_css')->firstOrFail()->update(['content' => '.direct{}']);

    expect(renderHead())->toContain('.direct{}')->not->toContain('.first{}');
});

it('puts the theme footer field before the global footer row', function (): void {
    GlobalSlot::factory()->footer()->create(['value' => '<script>global()</script>']);
    app(ThemeFields::class)->set('airside', 'footer_insert', '<script>theme()</script>');

    $footer = renderFooter();

    expect(strpos($footer, 'theme()'))->toBeLessThan(strpos($footer, 'global()'));
});

it('emits a script row once, in one script element, at its slot', function (): void {
    GlobalSlot::factory()->footer()->script()->create(['value' => 'window.pv = 1;']);
    app(ThemeFields::class)->set('airside', 'footer_insert', '<i>theme</i>');

    $footer = renderFooter();

    expect(substr_count($footer, 'window.pv = 1;'))->toBe(1)
        ->and($footer)->toContain('<script>window.pv = 1;</script>')
        ->and(substr_count($footer, '<script'))->toBe(1)
        ->and(strpos($footer, '<i>theme</i>'))->toBeLessThan(strpos($footer, 'window.pv'))
        ->and(renderHead())->not->toContain('window.pv');
});

it('emits a head script row after the theme head field', function (): void {
    GlobalSlot::factory()->script()->create(['value' => 'headScript();']);
    app(ThemeFields::class)->set('airside', 'head_insert', '<meta name="theme-head">');

    $head = renderHead();

    expect($head)->toContain('<script>headScript();</script>')
        ->and(strpos($head, 'theme-head'))->toBeLessThan(strpos($head, 'headScript()'));
});

it('does not emit a disabled script row', function (): void {
    GlobalSlot::factory()->footer()->script()->disabled()->create(['value' => 'off();']);

    expect(renderFooter())->not->toContain('off();');
});

it('orders script rows with other rows in the same slot', function (): void {
    GlobalSlot::factory()->footer()->script()->create(['value' => 'second();', 'order' => 2]);
    GlobalSlot::factory()->footer()->create(['value' => '<i>first</i>', 'order' => 1]);
    GlobalSlot::factory()->footer()->script()->create(['value' => 'third();', 'order' => 3]);

    $footer = renderFooter();

    expect(strpos($footer, '<i>first</i>'))->toBeLessThan(strpos($footer, 'second();'))
        ->and(strpos($footer, 'second();'))->toBeLessThan(strpos($footer, 'third();'));
});

it('drops script tags pasted around a script row', function (): void {
    GlobalSlot::factory()->footer()->script()->create(['value' => "  <script type=\"text/javascript\">\nwrapped();\n</script>\n"]);

    $footer = renderFooter();

    expect($footer)->toContain("<script>\nwrapped();\n</script>")
        ->and(substr_count($footer, '<script'))->toBe(1)
        ->and($footer)->not->toContain('text/javascript');
});

it('does not unwrap a script row that holds more than one block', function (): void {
    GlobalSlot::factory()->footer()->script()->create(['value' => '<script>a();</script><script>b();</script>']);

    expect(renderFooter())->toContain('<script><script>a();<\/script><script>b();<\/script></script>');
});

it('keeps an html comment opener in a script row from swallowing the closing tag', function (): void {
    GlobalSlot::factory()->footer()->script()->create(['value' => 'const snippet = "<!-- <script>";']);

    $footer = renderFooter();

    expect($footer)->toContain('<script>const snippet = "\x3C!-- <script>";</script>')
        ->and($footer)->not->toContain('<!--');
});

it('keeps a legacy html comment line in a script row and still closes the element', function (): void {
    GlobalSlot::factory()->footer()->script()->create(['value' => "<!-- legacy <script>\nfoo();"]);

    expect(renderFooter())->toContain("<script><!-- legacy \\x3Cscript>\nfoo();</script>");
});

it('treats a lone carriage return as a line break before a legacy html comment', function (): void {
    GlobalSlot::factory()->footer()->script()->create(['value' => "foo();\r<!-- legacy <script>\rbar();"]);

    expect(renderFooter())->toContain("<script>foo();\r<!-- legacy \\x3Cscript>\rbar();</script>");
});

it('emits a pasted script tag with a src attribute unchanged', function (): void {
    $tag = '<script data-x="a>b" src="https://cdn.example.com/x.js" async></script>';
    GlobalSlot::factory()->footer()->script()->create(['value' => $tag]);

    $footer = renderFooter();

    expect($footer)->toContain($tag)
        ->and(substr_count($footer, '<script'))->toBe(1);
});

it('unwraps a pasted script tag with a > inside a quoted attribute', function (): void {
    GlobalSlot::factory()->footer()->script()->create(['value' => '<script data-example="a>b">track();</script>']);

    $footer = renderFooter();

    expect($footer)->toContain('<script>track();</script>')
        ->and($footer)->not->toContain('b">');
});

it('keeps a script row from closing the script element', function (): void {
    GlobalSlot::factory()->footer()->script()->create(['value' => 'a();</script><b>x</b>']);

    $footer = renderFooter();

    expect(substr_count(strtolower($footer), '</script'))->toBe(1)
        ->and($footer)->toContain('<script>a();<\/script><b>x</b></script>');
});

it('emits html and css rows as before', function (): void {
    GlobalSlot::factory()->create(['value' => '<meta name="raw" content="x">']);
    GlobalSlot::factory()->css()->create(['value' => '.raw{color:red}']);

    $head = renderHead();

    expect($head)->toContain('<meta name="raw" content="x">')
        ->and($head)->toContain('<style>.raw{color:red}</style>')
        ->and($head)->not->toContain('<script');
});

it('refuses reorder, edit and toggle on a read-only list', function (): void {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->create());

    $a = GlobalSlot::factory()->css()->create(['name' => 'A', 'order' => 1]);
    $b = GlobalSlot::factory()->css()->create(['name' => 'B', 'order' => 2]);

    livewire(GlobalSlotList::class, ['key' => 'global', 'canEdit' => false])
        ->call('reorderTable', [$b->id, $a->id])
        ->assertActionHidden(TestAction::make('edit')->table($a))
        ->call('mountAction', 'edit', [], ['table' => true, 'recordKey' => (string) $a->id])
        ->call('callMountedAction')
        ->call('updateTableColumnState', 'enabled', (string) $a->id, false);

    expect($a->fresh()->order)->toBe(1)
        ->and($b->fresh()->order)->toBe(2)
        ->and($a->fresh()->name)->toBe('A')
        ->and($a->fresh()->enabled)->toBeTrue();
});

it('reorders and creates rows on an editable list', function (): void {
    Filament::setCurrentPanel('admin');

    $user = User::factory()->create();

    foreach (['view:global-slot', 'edit:global-slot'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        $user->givePermissionTo($name);
    }

    $this->actingAs($user->fresh());

    $a = GlobalSlot::factory()->css()->create(['order' => 1]);
    $b = GlobalSlot::factory()->css()->create(['order' => 2]);

    livewire(GlobalSlotList::class, ['key' => 'global'])
        ->call('reorderTable', [$b->id, $a->id])
        ->assertHasNoErrors();

    expect($b->fresh()->order)->toBeLessThan($a->fresh()->order);
});

it('emits the saved colour scheme before the theme css fields', function (): void {
    config(['presets.color_schemes' => outputSchemes()]);
    app(ThemeOptions::class)->register('airside', fn (): array => [
        ThemeOptions::colorSchemeSelect('one'),
        CodeEditor::make('custom_css')->default('')->meta('emit', 'css'),
    ]);
    $fields = app(ThemeFields::class);
    $fields->set('airside', 'custom_css', '.custom{}');
    $fields->set('airside', 'color_scheme', 'two');

    $head = renderHead();

    expect($head)->toContain('--color-primary-500: '.Color::all()['red'][500].';')
        ->and($head)->not->toContain(Color::all()['green'][500])
        ->and(strpos($head, '--color-primary-500'))->toBeLessThan(strpos($head, '.custom{}'));
});

it('emits the default colour scheme until another is saved', function (): void {
    config(['presets.color_schemes' => outputSchemes()]);
    app(ThemeOptions::class)->register('airside', fn (): array => [ThemeOptions::colorSchemeSelect('one')]);

    expect(renderHead())->toContain('--color-primary-500: '.Color::all()['green'][500].';');
});

it('emits nothing for an unknown colour scheme', function (): void {
    config(['presets.color_schemes' => outputSchemes()]);
    app(ThemeOptions::class)->register('airside', fn (): array => [ThemeOptions::colorSchemeSelect('one')]);
    ThemeSetting::factory()->create(['theme' => 'airside', 'name' => 'color_scheme', 'content' => 'gone']);

    expect(renderHead())->not->toContain('--color-primary');
});
