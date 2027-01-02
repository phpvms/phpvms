@props(['files', 'purchases' => null])

{{--
  A list of downloadable files (App\Models\File). Props: files, and purchases (App\Http\Data\DownloadListData),
  what the pilot owns and can afford. Without purchases, a priced file shows its price and a plain link; the
  download route refuses it until it is bought.
--}}
<ul {{ $attributes->class('m-0 grid list-none p-0') }} role="list">
    @foreach ($files as $file)
        @php
            $price = $file->isPriced() ? new \App\Support\Money($file->price) : null;
            $owned = $price && $purchases?->owns($file);
            $locked = $price && $purchases && ! $owned;
            $shortfall = $locked ? $purchases->shortfall($file) : null;
        @endphp
        <li wire:key="file-{{ $file->id }}" class="flex flex-wrap items-center justify-between gap-2 py-2 text-[13px]">
            <span class="min-w-0">
                @if ($locked)
                    <span class="font-medium">{{ $file->name }}</span>
                @else
                    <a href="{{ route('frontend.downloads.download', [$file->id]) }}" target="_blank" rel="noopener"
                       class="font-medium hover:underline">{{ $file->name }}</a>
                @endif
                @if ($file->description)
                    <span>{{ $file->description }}</span>
                @endif
            </span>
            <span class="flex flex-wrap items-center gap-3">
                @if ($file->download_count > 0)
                    <span class="font-mono text-[11px]">{{ $file->download_count }} {{ trans_choice('common.download', $file->download_count) }}</span>
                @endif
                @if ($shortfall)
                    <span>{{ $price }} · {{ __('downloads.to_go', ['amount' => $shortfall]) }}</span>
                @elseif ($locked)
                    <span x-data>
                        <x-ts-button type="button" sm x-on:click="$tsui.open.modal('buy-{{ $file->id }}')">{{ __('downloads.buy', ['price' => $price]) }}</x-ts-button>
                        <x-ts-modal id="buy-{{ $file->id }}" size="md" :title="$file->name">
                            <form id="buy-form-{{ $file->id }}" method="post" action="{{ route('frontend.downloads.purchase', $file->id) }}">
                                @csrf
                                <input type="hidden" name="price" value="{{ $file->price }}">
                                <p class="m-0 text-[13px]">{{ __('downloads.confirm', ['name' => $file->name, 'price' => $price, 'balance' => $purchases->balanceAfter($file)]) }}</p>
                            </form>
                            <x-slot:footer>
                                <x-ts-button type="button" color="slate" light x-on:click="$tsui.close.modal('buy-{{ $file->id }}')">{{ __('common.cancel') }}</x-ts-button>
                                <x-ts-button submit form="buy-form-{{ $file->id }}">{{ __('downloads.buy', ['price' => $price]) }}</x-ts-button>
                            </x-slot:footer>
                        </x-ts-modal>
                    </span>
                @elseif ($owned)
                    <x-ts-badge color="green" light :text="__('downloads.owned')" />
                @elseif ($price)
                    <span>{{ $price }}</span>
                @endif
            </span>
        </li>
    @endforeach
</ul>
