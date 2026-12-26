@extends('app')

@section('title', __('credits.title'))

@section('content')
    <x-vms::page name="credits" :label="__('credits.title')">
        <x-vms::page.header :title="__('credits.title')" :description="__('credits.description')" />

        <div class="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
            <x-ts-card>
                <x-slot:header>
                    <div class="grid gap-0.5"><h2 class="text-sm font-semibold">phpvms</h2><p class="text-xs font-normal text-dark-500 dark:text-dark-400">{{ __('credits.tagline') }}</p></div>
                </x-slot:header>
                <img src="{{ public_asset('/assets/img/logo_blue_bg.svg') }}" alt="" class="w-full rounded-md" />
                <x-slot:footer>
                    <a href="https://docs.phpvms.net" target="_blank" rel="noopener" class="hover:underline">{{ __('credits.documents_and_guides') }}</a>
                    <a href="https://docs.phpvms.net/#license" target="_blank" rel="noopener" class="hover:underline">{{ __('credits.license') }}</a>
                </x-slot:footer>
            </x-ts-card>

            <div class="grid content-start gap-3">
                @foreach ($modules as $module)
                    <x-ts-card wire:key="module-{{ $loop->index }}">
                        <x-slot:header>
                            <div class="grid gap-0.5"><h2 class="text-sm font-semibold">{{ $module->name }}</h2><p class="text-xs font-normal text-dark-500 dark:text-dark-400">{{ $module->description }}</p></div>
                        </x-slot:header>
                        @if ($module->version)
                            <p class="font-mono text-[13px]">{{ __('credits.version', ['version' => $module->version]) }}</p>
                        @endif
                        <x-slot:footer>
                            <x-ts-badge :color="\Modules\PhpvmsAirsideTheme\Support\StateColor::tallstack($module->active ? 'success' : 'warning')" light :data-state="$module->active ? 'success' : 'warning'">{{ $module->active ? __('common.active') : __('credits.not_active') }}</x-ts-badge>
                            <span class="flex flex-wrap gap-3">
                                @if ($module->attribution)
                                    <a href="{{ $module->attribution->url }}" target="_blank" rel="noopener" class="hover:underline">{{ $module->attribution->text }}</a>
                                @endif
                                @if ($module->readme_url)
                                    <a href="{{ $module->readme_url }}" target="_blank" rel="noopener" class="hover:underline">{{ __('credits.readme') }}</a>
                                @endif
                                @if ($module->license_url)
                                    <a href="{{ $module->license_url }}" target="_blank" rel="noopener" class="hover:underline">{{ __('credits.license') }}</a>
                                @endif
                            </span>
                        </x-slot:footer>
                    </x-ts-card>
                @endforeach
            </div>
        </div>
    </x-vms::page>
@endsection
