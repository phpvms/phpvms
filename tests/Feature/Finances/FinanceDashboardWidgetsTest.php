<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\Finances\BalanceStatWidget;
use App\Filament\Widgets\Finances\CostsStatWidget;
use App\Filament\Widgets\Finances\FinanceTrendChart;
use App\Filament\Widgets\Finances\NetStatWidget;
use App\Filament\Widgets\Finances\RevenueStatWidget;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use MDDev\DynamicDashboard\Contracts\DynamicWidget;

/**
 * @return list<class-string<RevenueStatWidget|CostsStatWidget|NetStatWidget|BalanceStatWidget|FinanceTrendChart>>
 */
function dashboardFinanceWidgets(): array
{
    return [
        RevenueStatWidget::class,
        CostsStatWidget::class,
        NetStatWidget::class,
        BalanceStatWidget::class,
        FinanceTrendChart::class,
    ];
}

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesPermissionsSeeder::class);
});

it('offers the finance cards and chart to the dashboard', function (): void {
    foreach (dashboardFinanceWidgets() as $widget) {
        expect($widget)->toImplement(DynamicWidget::class)
            ->and($widget::availableForDashboard())->toContain(Dashboard::class);
    }
});

it('does not add them to the default layout', function (): void {
    $defaults = collect(new ReflectionClassConstant(Dashboard::class, 'DEFAULT_WIDGETS')->getValue())
        ->pluck('type')
        ->all();

    expect(array_intersect($defaults, dashboardFinanceWidgets()))->toBe([]);
});

it('hides them from users without the finances permission', function (): void {
    $this->actingAs(User::factory()->create());

    foreach (dashboardFinanceWidgets() as $widget) {
        expect($widget::canView())->toBeFalse();
    }

    $this->actingAs(createAdminUser());

    foreach (dashboardFinanceWidgets() as $widget) {
        expect($widget::canView())->toBeTrue();
    }
});
