<?php

declare(strict_types=1);

namespace App\Features\AdminTabs;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AdminTabsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('admin-tabs', classNamespace: 'App\\Features\\AdminTabs\\Livewire', classPath: __DIR__.'/Livewire');
    }
}
