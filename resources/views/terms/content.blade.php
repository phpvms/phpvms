{{-- The published page at /terms, or the built-in text when there is no such public page. --}}
@php($terms = app(\App\Services\PageService::class)->resolve('/terms'))
@if ($terms?->public)
    <x-page-sections :page="$terms" />
@else
    {!! \App\Features\Pages\Sections\Placeholders::fill(view('terms.default')->render()) !!}
@endif
