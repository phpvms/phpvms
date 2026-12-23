<?php

declare(strict_types=1);

namespace App\Features\Comments;

use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Registers the comments slice's Livewire components as `<livewire:comments::name />`.
 */
class CommentsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::addNamespace('comments', classNamespace: 'App\\Features\\Comments\\Livewire', classPath: __DIR__.'/Livewire');
    }
}
