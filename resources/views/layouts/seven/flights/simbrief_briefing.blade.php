@extends('app')
@section('title', __('simbrief.briefing.title'))

@section('content')
  <div class="row">
    <div class="col-md-6 col-sm-12">
      <h2>{{ $simbrief->ofp->general->icao_airline }}{{ $simbrief->ofp->general->flight_number }}
        : {{ __('simbrief.briefing.route', ['from' => $simbrief->ofp->origin->icao_code, 'to' => $simbrief->ofp->destination->icao_code]) }}</h2>
    </div>
    <div class="col-md-6 col-sm-12">
      <div class="d-grid d-md-flex justify-content-md-end">
        <div class="btn-group" role="group" aria-label="{{ __('simbrief.briefing.actions') }}">
          <div class="btn-group" role="group">
            <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
              SimBrief
            </button>
            <ul class="dropdown-menu">
              @if (!empty($simbrief->ofp->params->static_id) && $user->id === $simbrief->user_id)
                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#OFP_Edit">{{ __('simbrief.briefing.edit') }}</a></li>
              @endif
              <li><a class="dropdown-item" href="{{ url(route('frontend.simbrief.generate_new', [$simbrief->id])) }}">{{ __('simbrief.briefing.generate_new') }}</a></li>
            </ul>
          </div>
          @if ($acars_plugin)
            <div class="btn-group" role="group">
              <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                {{ __('simbrief.briefing.fly_now') }}
              </button>
              <ul class="dropdown-menu">
                @if ($bid)
                  <li><a href="vmsacars:bid/{{$bid->id}}"
                         class="dropdown-item">{{ __('flights.load_in_vmsacars') }}</a></li>
                @else
                  <li><a href="vmsacars:flight/{{$flight->id}}"
                     class="dropdown-item">{{ __('flights.load_in_vmsacars') }}</a></li>
                @endif
              </ul>
            </div>
          @endif
        </div>
      </div>
      </div>
      {{--
    </div>
    @if (!empty($simbrief->ofp->params->static_id) && $user->id === $simbrief->user_id)
    <div class="col">
        <a class="btn btn-secondary btn-sm"
           style="margin-top: -10px; margin-bottom: 5px"
           href="#"
           data-toggle="modal" data-target="#OFP_Edit">Edit OFP</a>
    </div>
    @endif
    <div class="col">
      <a class="btn btn-primary btn-sm"
         style="margin-top: -10px; margin-bottom: 5px"
         href="{{ url(route('frontend.simbrief.generate_new', [$simbrief->id])) }}">Generate New OFP</a>
    </div>
    <div class="col">
      @if ($acars_plugin)
        @if ($bid)
          <a href="vmsacars:bid/{{$bid->id}}"
             style="margin-top: -10px; margin-bottom: 5px"
             class="btn btn-info btn-sm">Load in vmsACARS</a>
        @else
          <a href="vmsacars:flight/{{$flight->id}}"
             style="margin-top: -10px; margin-bottom: 5px"
             class="btn btn-info btn-sm">Load in vmsACARS</a>
        @endif
      @endif
    </div>
    --}}
  </div>

  <div class="row">
    <div class="col-md-12">
      <div class="row">
        <div class="col-6">
          <div class="d-grid gap-3">
          <div class="card">
            <div class="card-header bg-primary text-white">
              {{ __('simbrief.briefing.dispatch_information') }}
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-4 text-center">
                  <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ trans_choice('common.flight', 1) }}</p>
                    <p class="border rounded p-1 small text-monospace">
                      {{ $simbrief->ofp->general->icao_airline }}{{ $simbrief->ofp->general->flight_number }}</p>
                  </div>
                </div>

                <div class="col-4 text-center">
                  <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ __('common.departure') }}</p>
                    <p class="border rounded p-1 small text-monospace">
                      {{ $simbrief->ofp->origin->icao_code }}@if(!empty($simbrief->ofp->origin->plan_rwy))
                        /{{ $simbrief->ofp->origin->plan_rwy }}
                      @endif
                    </p>
                  </div>
                </div>

                <div class="col-4 text-center">
                  <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ __('common.arrival') }}</p>
                    <p class="border rounded p-1 small text-monospace">
                      {{ $simbrief->ofp->destination->icao_code }}@if(!empty($simbrief->ofp->destination->plan_rwy))
                        /{{ $simbrief->ofp->destination->plan_rwy }}
                      @endif
                    </p>
                  </div>
                </div>
              </div>

              <hr/>

              <div class="row">

                <div class="col-4 text-center">
                  <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ __('common.aircraft') }}</p>
                    <p class="border rounded p-1 small text-monospace">
                      {{ $simbrief->ofp->aircraft->name }}</p>
                  </div>
                </div>

                <div class="col-4 text-center">
                  <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ __('simbrief.briefing.enroute_time') }}</p>
                    <p class="border rounded p-1 small text-monospace">{{ \Carbon\Carbon::createFromFormat('H:i:s', $simbrief->ofp->times->est_time_enroute)->format('H\h i\m') }}</p>
                  </div>
                </div>

                <div class="col-4 text-center">
                  <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ __('simbrief.briefing.cruise_altitude') }}</p>
                    <p class="border rounded p-1 small text-monospace">
                      {{ $simbrief->ofp->general->initial_altitude }}</p>
                  </div>
                </div>

              </div>

              <hr/>

              @if (!empty($simbrief->ofp->general->dx_rmk))
                <div class="row">
                  <div class="col-12">
                    <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ __('simbrief.briefing.dispatcher_remarks') }}</p>
                      <p class="border rounded p-1 small text-monospace">
                        @foreach($simbrief->ofp->general->dx_rmk as $rmk)
                          {{ $rmk }}<br />
                        @endforeach
                      </p>
                    </div>
                  </div>
                </div>
              @endif

              @if (!empty($simbrief->ofp->general->sys_rmk))
                <div class="row">
                  <div class="col-12">
                    <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ __('simbrief.briefing.system_remarks') }}</p>
                      <p class="border rounded p-1 small text-monospace">
                        @foreach($simbrief->ofp->general->sys_rmk as $rmk)
                          {{ $rmk }}<br />
                        @endforeach
                      </p>
                    </div>
                  </div>
                </div>
              @endif
            </div>
          </div>

          <div class="card">
            <div class="card-header bg-primary text-white"><i class="fas fa-info-circle"></i>
              &nbsp;{{ __('simbrief.briefing.flight_plan') }}
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-12">
                  <p class="border rounded p-1 small text-monospace">
                    {!! nl2br(e($simbrief->ofp->atc->flightplan_text)) !!}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <div class="card">
            <div class="card-header bg-primary text-white">{{ __('flights.weather') }}</div>
            <div class="card-body">
              <div class="row">
                <div class="col-12">
                  <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ __('simbrief.briefing.departure_metar') }}</p>
                    <p
                      class="border  rounded p-1 small text-monospace">{{ $simbrief->ofp->weather->orig_metar }}</p>
                  </div>
                  <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ __('simbrief.briefing.departure_taf') }}</p>
                    <p
                      class="border  rounded p-1 small text-monospace">{{ $simbrief->ofp->weather->orig_taf }}</p>
                  </div>
                  <hr/>
                  <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ __('simbrief.briefing.destination_metar') }}</p>
                    <p
                      class="border  rounded p-1 small text-monospace">{{ $simbrief->ofp->weather->dest_metar }}</p>
                  </div>
                  <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ __('simbrief.briefing.destination_taf') }}</p>
                    <p
                      class="border  rounded p-1 small text-monospace">{{ $simbrief->ofp->weather->dest_taf }}</p>
                  </div>
                  <hr/>
                  @if(!empty($simbrief->ofp->weather->altn_metar))
                    <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ __('simbrief.briefing.alternate_metar') }}</p>
                      <p
                        class="border  rounded p-1 small text-monospace">{{ $simbrief->ofp->weather->altn_metar[0] }}</p>
                    </div>
                  @endif
                  @if(!empty($simbrief->ofp->weather->altn_taf))
                    <div><p class="small text-uppercase pb-sm-0 mb-sm-1">{{ __('simbrief.briefing.alternate_taf') }}</p>
                      <p
                        class="border  rounded p-1 small text-monospace">{{ $simbrief->ofp->weather->altn_taf[0] }}</p>
                    </div>
                  @endif
                </div>
              </div>
            </div>
          </div>
        </div>
        </div>

        <div class="col-6">
          <div class="form-container">
            <div class="fs-5">
              {{ __('simbrief.briefing.download_flight_plan') }}
            </div>
            <div class="form-container-body">
              <div class="row">
                <div class="col-12 d-flex align-items-center">
                  <select id="download_fms_select" class="form-select me-2">
                  @foreach($simbrief->files as $fms)
                    <option value="{{ $fms['url'] }}">{{ $fms['name'] }}</option>
                  @endforeach
                  </select>
                  <button id="download_fms"
                     type="submit"
                     class="btn btn-success"><i class="bi bi-download"></i></button>
                </div>
              </div>
            </div>
            </div>
            <div class="fs-5 mt-3">{{ __('simbrief.briefing.prefile_online') }}</div>
            <div class="btn-group my-3 w-100" role="group" aria-label="{{ __('simbrief.briefing.prefile_atc') }}">
            <a href="{{ $simbrief->ofp->prefile->ivao->link }}" target="_blank" style="background: #0D2C99; color: white;" class="btn w-25">IVAO</a>
            <a href="{{ $simbrief->ofp->prefile->vatsim->link }}" target="_blank" style="background: #29B473; color: white;" class="btn w-25">VATSIM</a>
            <a href="{{ $simbrief->ofp->prefile->poscon->link }}" target="_blank" style="background: #403a60; color: white;" class="btn w-25">POSCON</a>
            <a href="http://skyvector.com/?chart=304&amp;fpl={{ $simbrief->ofp->origin->icao_code}} {{ $simbrief->ofp->general->route }} {{ $simbrief->ofp->destination->icao_code}}" target="_blank" class="btn btn-info w-25">{{ __('simbrief.briefing.view_skyvector') }}</a>
            </div>
          <div class="card">
            <div class="card-header bg-primary text-white"><i class="fas fa-info-circle"></i>
              &nbsp;OFP
            </div>
            <div class="card-body">
              <div class="overflow-auto" style="height: 750px;">
                {!! str($simbrief->ofp->text->plan_html)->sanitizeHtml() !!}
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row mt-3">
        <div class="col-12">
          <div class="card">
            <div class="card-header bg-primary text-white">
              {{ __('simbrief.briefing.flight_maps') }}
            </div>
            <div class="card-body">
              @foreach($simbrief->images->chunk(2) as $images)
                <div class="row">
                  @foreach($images as $image)
                    <div class="col-6 text-center mb-4">
                      <img src="{{ $image['url'] }}" alt="{{ $image['name'] }}" class="w-100"/>
                      <small class="text-muted">{{ $image['name'] }}</small>
                    </div>
                  @endforeach
                </div>
              @endforeach
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>

  {{-- SimBrief Edit Modal --}}
  @if(!empty($simbrief->ofp->params->static_id))
    <div class="modal fade" id="OFP_Edit" data-backdrop="static" data-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
      <div class="modal-dialog" style="max-width: 1020px;">
        <div class="modal-content p-0" style="border-radius: 5px;">
          <div class="modal-header p-1">
            <h5 class="modal-title m-1 p-0">SimBrief</h5>
            <span class="close"><i class="fas fa-times-circle" data-dismiss="modal" aria-label="{{ __('common.close') }}" aria-hidden="true"></i></span>
          </div>
          <div class="modal-body p-0">
            <iframe src="https://www.simbrief.com/system/dispatch.php?editflight=last&static_id={{ $simbrief->ofp->params->static_id }}" style="width: 100%; height: 80vh;" frameBorder="0" title="SimBrief"></iframe>
          </div>
          <div class="modal-footer text-right p-1">
            <a
              class="btn btn-success btn-sm m-1 p-1"
              href="{{ route('frontend.simbrief.update_ofp') }}?ofp_id={{ $simbrief->id }}&flight_id={{ $simbrief->flight_id }}&aircraft_id={{ $simbrief->aircraft_id }}&sb_userid={{ $simbrief->ofp->params->user_id }}&sb_static_id={{ $simbrief->ofp->params->static_id }}">
              {{ __('simbrief.briefing.download_updated') }}
            </a>
            <button type="button" class="btn btn-danger btn-sm m-1 p-1" data-bs-dismiss="modal">{{ __('common.close') }}</button>
          </div>
        </div>
      </div>
    </div>
  @endif
@endsection

@section('scripts')
  <script>
    new TomSelect('#download_fms_select', {
      create: false,
      sortField: 'text',
    });
    document.addEventListener('DOMContentLoaded', function () {
      document.getElementById("download_fms").addEventListener('click', function (e) {
      e.preventDefault();
      const button = this;
      button.disabled = true;
      button.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';

      const select = document.getElementById("download_fms_select");
      const link = select.options[select.selectedIndex].value;
      console.log('Downloading FMS: ', link);
      const a = document.createElement('a');
      a.href = link;
      a.download = '';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);

      setTimeout(() => {
        button.disabled = false;
        button.innerHTML = '<i class="bi bi-download"></i>';
      }, 3000);
      });
    });
  </script>
@endsection
