@if($awards->count() > 0)
  <div class="card border-blue-bottom">
    <div class="card-body">
      <table class="table">
        <tr>
          <td>{{ __('filament.user_ident') }}</td>
          <td>{{ __('common.name') }}</td>
          <td>{{ __('common.award') }}</td>
          <td>{{ __('common.date') }}</td>
        </tr>
        @foreach($awards as $a)
          <tr>
            <td>{{ optional($a->user)->ident }}</td>
            <td>{{ optional($a->user)->name_private }}</td>
            <td>{{ optional($a->award)->name }}</td>
            <td>{{ $a->created_at->format('d.M.Y H:i') }}</td>
          </tr>
        @endforeach
      </table>
    </div>
  </div>
@endif