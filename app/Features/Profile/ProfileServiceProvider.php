<?php

declare(strict_types=1);

namespace App\Features\Profile;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;
use Livewire\Livewire;

/**
 * Registers the profile slice's Livewire components as `<livewire:profile::name />`,
 * and hands every theme's `profile.security` partial its SecuritySection.
 *
 * The classes are core; each component names its view explicitly, so the
 * markup resolves through the active theme.
 */
class ProfileServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('profile', classNamespace: 'App\\Features\\Profile\\Livewire', classPath: __DIR__.'/Livewire');

        View::composer('profile.security', function (ViewInstance $view): void {
            $user = Auth::user();

            if ($user instanceof User) {
                $view->with('security', SecuritySection::for($user, request()->session()));
            }
        });
    }
}
