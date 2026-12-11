<?php

declare(strict_types=1);

use App\Models\Role;
use App\Models\User;

use function Pest\Laravel\actingAs;

it('mounts the topbar Livewire hooks without writing an inline template to the compiled views dir', function (): void {
    // Blade::render('@livewire($component)') stored its source here, where view:clear could delete it mid-request.
    $inlineSource = config('view.compiled').'/'.hash('xxh128', '@livewire($component)').'.blade.php';
    @unlink($inlineSource);

    $role = Role::create(['name' => Role::superAdminName(), 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($role);

    actingAs($user)->get('/admin')->assertOk()->assertSeeHtml('wire:name="filament.command-palette"')->assertSeeHtml('wire:name="filament.clear-caches"');

    expect(file_exists($inlineSource))->toBeFalse();
});
