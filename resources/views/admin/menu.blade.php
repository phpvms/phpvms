<li>
  <a href="{{ url('/admin') }}"><i class="pe-7s-display1"></i>{{ __('filament.legacy_menu.dashboard') }}</a>
</li>

<li>
  <a data-toggle="collapse" href="#operations_menu" class="menu operations_menu" aria-expanded="true">
    <h5>{{ __('filament.legacy_menu.operations') }}&nbsp;<b class="pe-7s-angle-right"></b></h5>
  </a>

  <div class="collapse" id="operations_menu" aria-expanded="true">
    <ul class="nav">
      @can('view:pirep')
        <li><a href="{{ \App\Filament\Resources\Pireps\PirepResource::getUrl() }}"><i class="pe-7s-cloud-upload"></i>{{ __('filament.legacy_menu.pireps') }}
            <span data-toggle="tooltip" title="3 New" class="badge bg-light-blue pull-right">3</span>
          </a>
        </li>
      @endcan

      @can('view:flight')
        <li><a href="{{ \App\Filament\Resources\FlightBundles\FlightBundleResource::getUrl() }}"><i class="pe-7s-vector"></i>{{ __('filament.legacy_menu.flights') }}</a>
        </li>
      @endcan

      @can('view:subfleet')
        <li><a href="{{ \App\Filament\Resources\Subfleets\SubfleetResource::getUrl() }}"><i class="pe-7s-plane"></i>{{ __('filament.legacy_menu.fleet') }}</a>
        </li>
      @endcan

      @can('view:fare')
        <li><a href="{{ \App\Filament\Resources\Fares\FareResource::getUrl() }}"><i class="pe-7s-graph2"></i>{{ __('filament.legacy_menu.fares') }}</a></li>
      @endcan

      @can('view:finances')
        <li><a href="{{ \App\Filament\Pages\Finances::getUrl() }}"><i class="pe-7s-display1"></i>{{ __('filament.legacy_menu.finances') }}</a></li>
      @endcan

      @can('view:user')
        <li><a href="{{ \App\Filament\Resources\Users\UserResource::getUrl() }}"><i class="pe-7s-users"></i>{{ __('filament.legacy_menu.users') }}</a>
        </li>
      @endcan
    </ul>
  </div>
</li>

<li>
  <a data-toggle="collapse" href="#config_menu" class="menu config_menu" aria-expanded="true">
    <h5>{{ __('filament.legacy_menu.config') }}&nbsp<b class="pe-7s-angle-right"></b></h5>
  </a>

  <div class="collapse" id="config_menu" aria-expanded="true">
    <ul class="nav">
      @can('view:airline')
        <li><a href="{{ \App\Filament\Resources\Airlines\AirlineResource::getUrl() }}"><i class="pe-7s-paper-plane"></i>{{ __('filament.legacy_menu.airlines') }}</a>
        </li>
      @endcan

      @can('view:sim-brief-airframe')
        <li><a href="{{ \App\Filament\Resources\SimBriefAirframes\SimBriefAirframeResource::getUrl() }}"><i class="pe-7s-plane"></i>{{ __('filament.legacy_menu.sb_airframes') }}</a></li>
      @endcan

      @can('view:airport')
        <li><a href="{{ \App\Filament\Resources\Airports\AirportResource::getUrl() }}"><i
              class="pe-7s-map-marker"></i>{{ __('filament.legacy_menu.airports') }}</a></li>
      @endcan

      @can('view:expense')
        <li><a href="{{ \App\Filament\Resources\Expenses\ExpenseResource::getUrl() }}"><i class="pe-7s-cash"></i>{{ __('filament.legacy_menu.expenses') }}</a>
        </li>
      @endcan

      @can('view:rank')
        <li><a href="{{ \App\Filament\Resources\Ranks\RankResource::getUrl() }}"><i class="pe-7s-graph1"></i>{{ __('filament.legacy_menu.ranks') }}</a>
        </li>
      @endcan

      @can('view:typerating')
        <li><a href="{{ \App\Filament\Resources\Typeratings\TyperatingResource::getUrl() }}"><i class="pe-7s-plane"></i>{{ __('filament.legacy_menu.type_ratings') }}</a>
        </li>
      @endcan

      @can('view:award')
        <li><a href="{!! \App\Filament\Resources\Awards\AwardResource::getUrl() !!}"><i class="pe-7s-diamond"></i>{{ __('filament.legacy_menu.awards') }}</a>
        </li>
      @endcan

      @can('view:role')
        <li><a href="{{ \App\Filament\Resources\Roles\RoleResource::getUrl() }}"><i
              class="pe-7s-network"></i>{{ __('filament.legacy_menu.roles') }}</a></li>
      @endcan

      @can('view:page')
        <li><a href="{{ \App\Filament\Resources\Pages\PageResource::getUrl() }}"><i class="pe-7s-note"></i>{{ __('filament.legacy_menu.pages_links') }}</a>
        </li>
      @endcan

      @can('view:settings')
      <li><a href="{{ \App\Filament\Pages\Settings::getUrl() }}"><i class="pe-7s-config"></i>{{ __('filament.legacy_menu.settings') }}</a></li>
      @endcan

      @can('view:modules')
        @php
            // The Addon Manager is a bundled module, but its files can be removed
            // and its row disabled (AddonAutoLoader only registers enabled addons).
            // Resolve the URL defensively so a missing/unregistered page hides this
            // one link instead of throwing and breaking the whole admin menu.
            $addonManagerUrl = null;
            if (class_exists(\Modules\AddonManager\Filament\Pages\Addons::class)) {
                try {
                    $addonManagerUrl = \Modules\AddonManager\Filament\Pages\Addons::getUrl();
                } catch (\Throwable) {
                    $addonManagerUrl = null;
                }
            }
        @endphp
        @if ($addonManagerUrl)
          <li><a href="{{ $addonManagerUrl }}"><i class="pe-7s-box2"></i>{{ __('filament.legacy_menu.addons_modules') }}</a></li>
        @endif
      @endcan

      @can('view:maintenance')
        <li><a href="{{ \App\Filament\Pages\Maintenance::getUrl() }}"><i class="pe-7s-tools"></i>{{ __('filament.legacy_menu.maintenance') }}</a></li>
      @endcan

      @can('view:activity')
        <li><a href="{{ \App\Filament\Resources\ActivityLogs\ActivityLogResource::getUrl() }}"><i class="pe-7s-news-paper"></i>{{ __('filament.legacy_menu.activities') }}</a></li>
      @endcan
    </ul>
  </div>
</li>

