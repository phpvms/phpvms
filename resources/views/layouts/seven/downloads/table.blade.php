<ul class="list-group">
  @foreach($files as $file)
    @php
      // $purchases is an App\Http\Data\DownloadListData
      $owned = isset($purchases) && $purchases->owns($file);
      $locked = $file->isPriced() && !$owned;
      $shortfall = $locked && isset($purchases) ? $purchases->shortfall($file) : null;
      $price = $file->isPriced() ? new \App\Support\Money($file->price) : null;
    @endphp
    <li class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2">
      <span>
        @if($locked)
          {{ $file->name }}
        @else
          <a href="{{route('frontend.downloads.download', [$file->id])}}" target="_blank"
             @if($file->isExternalFile || ($owned && str_starts_with((string) $file->path, 'http'))) data-external-redirect="{{ $file->path }}" @endif>{{ $file->name }}</a>
        @endif

        {{-- only show description is one is provided --}}
        @if($file->description)
          - {{$file->description}}
        @endif
        @if ($file->download_count > 0)
          <span> - {{ $file->download_count.' '.trans_choice('common.download', $file->download_count) }}</span>
        @endif
      </span>

      @if($shortfall)
        <span>{{ $price }} · {{ __('downloads.to_go', ['amount' => $shortfall]) }}</span>
      @elseif($locked && isset($purchases))
        <form method="post" action="{{ route('frontend.downloads.purchase', $file->id) }}"
              onsubmit="return confirm(@js(__('downloads.confirm', ['name' => $file->name, 'price' => $price, 'balance' => $purchases->balanceAfter($file)])))">
          @csrf
          <input type="hidden" name="price" value="{{ $file->price }}">
          <button type="submit" class="btn btn-primary btn-sm">{{ __('downloads.buy', ['price' => $price]) }}</button>
        </form>
      @elseif($locked)
        <span>{{ $price }}</span>
      @elseif($file->isPriced())
        <span class="badge text-bg-success">{{ __('downloads.owned') }}</span>
      @endif
    </li>
  @endforeach
</ul>
