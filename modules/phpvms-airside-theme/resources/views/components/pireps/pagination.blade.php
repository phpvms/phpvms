@props(['currentPage', 'lastPage'])

{{--
  Centred page links (UPagination): previous, the first and last page, the pages around the current one
  with gaps shown as an ellipsis, next. Props: currentPage, lastPage. Renders nothing for a single page.
--}}
@php
    $pages = collect([1, $lastPage])
        ->merge(range(max(1, $currentPage - 2), min($lastPage, $currentPage + 2)))
        ->unique()
        ->sort()
        ->values();
    $url = fn (int $page): string => route('frontend.pireps.index', ['page' => $page]);
    $link = 'inline-flex size-8 items-center justify-center rounded-md text-[13px]';
@endphp
@if ($lastPage > 1)
    <nav {{ $attributes->class('vms-logbook-pager flex flex-wrap items-center justify-center gap-1') }} aria-label="{{ __('airside.common.pagination') }}">
        @if ($currentPage > 1)
            <a href="{{ $url($currentPage - 1) }}" wire:navigate class="{{ $link }}" aria-label="{{ __('airside.common.previous_page') }}" rel="prev"><span aria-hidden="true">‹</span></a>
        @else
            <span class="{{ $link }} opacity-50" aria-disabled="true"><span aria-hidden="true">‹</span></span>
        @endif

        @foreach ($pages as $page)
            @if (! $loop->first && $page - $pages[$loop->index - 1] > 1)
                <span class="inline-flex size-8 items-center justify-center" aria-hidden="true">…</span>
            @endif

            @if ($page === $currentPage)
                <span class="{{ $link }} font-semibold" aria-current="page">{{ $page }}</span>
            @else
                <a href="{{ $url($page) }}" wire:navigate class="{{ $link }}" aria-label="{{ __('airside.common.page', ['page' => $page]) }}">{{ $page }}</a>
            @endif
        @endforeach

        @if ($currentPage < $lastPage)
            <a href="{{ $url($currentPage + 1) }}" wire:navigate class="{{ $link }}" aria-label="{{ __('airside.common.next_page') }}" rel="next"><span aria-hidden="true">›</span></a>
        @else
            <span class="{{ $link }} opacity-50" aria-disabled="true"><span aria-hidden="true">›</span></span>
        @endif
    </nav>
@endif
