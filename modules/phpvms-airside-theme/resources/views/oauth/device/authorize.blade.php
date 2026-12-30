<x-vms::layouts.account :title="__('oauth.authorized_apps')">
    <x-vms::auth.section as="h1" id="authorize_heading" icon="plugs-connected" :title="$client->name" :description="__('oauth.authorize_request', ['client' => $client->name])">
        {{-- Passport's device code entity carries no user code, so it comes from the URL it was looked up by. --}}
        <div class="grid gap-2 text-center">
            <p class="text-sm font-medium">@lang('common.code')</p>
            <p class="rounded-md bg-gray-50 py-3 pl-[0.2em] font-mono text-3xl font-semibold tracking-[0.2em] dark:bg-dark-900/40">{{ Str::upper(str_replace('-', '', $request->query('user_code'))) }}</p>
            <p class="text-pretty text-[13px]">{{ __('oauth.device_compare', ['client' => $client->name]) }}</p>
        </div>

        @if (count($scopes) > 0)
            <div class="grid gap-2">
                <p class="text-sm font-medium">@lang('oauth.scopes')</p>
                <ul class="grid gap-1 text-[13px]">
                    @foreach ($scopes as $scope)
                        <li class="rounded-md bg-gray-50 px-3 py-1.5 dark:bg-dark-900/40">{{ \App\Support\ApiScope::tryFrom($scope->id)?->description() ?? $scope->description }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-2 gap-2">
            <form method="post" action="{{ route('passport.device.authorizations.approve') }}" class="grid">
                @csrf
                <input type="hidden" name="auth_token" value="{{ $authToken }}" />
                <x-ts-button submit>{{ __('common.confirm') }}</x-ts-button>
            </form>

            <form method="post" action="{{ route('passport.device.authorizations.deny') }}" class="grid">
                @csrf
                @method('DELETE')
                <input type="hidden" name="auth_token" value="{{ $authToken }}" />
                <x-ts-button submit color="secondary" outline>{{ __('common.cancel') }}</x-ts-button>
            </form>
        </div>
    </x-vms::auth.section>
</x-vms::layouts.account>
