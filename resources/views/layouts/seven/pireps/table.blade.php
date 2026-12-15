<div class="card">
  <div class="card-body">
<div class="table-responsive">
  <table class="table table-hover table-striped">
    <thead>
    <tr>
      <th>@sortablelink('flight_number', trans_choice('common.flight', 1))</th>
      <th>@sortablelink('dpt_airport_id', __('common.departure'))</th>
      <th>@sortablelink('arr_airport_id', __('common.arrival'))</th>
      <th>@sortablelink('aircraft_id', __('common.aircraft'))</th>
      <th class="text-center">@sortablelink('flight_time', __('flights.flight_time'))</th>
      <th class="text-center">@sortablelink('status', __('common.status'))</th>
      <th>@sortablelink('submitted_at', __('pireps.submitted'))</th>
      <th></th>
    </tr>
    </thead>
    <tbody>

    @foreach($pireps as $pirep)
      <tr>
        <td>
          <a href="{{ route('frontend.pireps.show', [$pirep->id]) }}">{{ $pirep->ident }}</a>
        </td>
        <td>
          @if($pirep->dpt_airport){{ $pirep->dpt_airport->name }}@endif
                  (<a href="{{route('frontend.airports.show', [$pirep->dpt_airport_id])}}">{{ $pirep->dpt_airport->icao }}</a>)
        </td>
        <td>
          @if($pirep->arr_airport){{ $pirep->arr_airport->name }}@endif
                  (<a href="{{route('frontend.airports.show', [$pirep->arr_airport_id])}}">{{ $pirep->arr_airport->icao }}</a>)
        </td>
        <td>
          @if($pirep->aircraft)
            {{ optional($pirep->aircraft)->ident }}
          @else
            -
          @endif
        </td>
        <td class="text-center">
          @minutestotime($pirep->flight_time)
        </td>
        <td class="text-center">
          @php
            $color = 'bg-info';
            if($pirep->state === PirepState::PENDING) {
                $color = 'bg-warning';
            } elseif ($pirep->state === PirepState::ACCEPTED) {
                $color = 'bg-success';
            } elseif ($pirep->state === PirepState::REJECTED) {
                $color = 'bg-danger';
            }
          @endphp
          <div class="badge {{ $color }}">{{ $pirep->state->getLabel() }}</div>
        </td>
        <td>
          @if(filled($pirep->submitted_at))
            {{ $pirep->submitted_at->diffForHumans() }}
          @endif
        </td>
        <td>
          @if(!$pirep->read_only)
            <a href="{{ route('frontend.pireps.edit', [$pirep->id]) }}"
               class="btn btn-outline-info btn-sm"
               style="z-index: 9999"
               title="@lang('common.edit')">
              @lang('common.edit')
            </a>
          @endif
        </td>
      </tr>
    @endforeach

    </tbody>
  </table>
</div>
<div class="row">
  <div class="col-12 text-center">
    {{ $pireps->withQueryString()->links('pagination.bootstrap-5') }}
  </div>
</div>
</div>
</div>
