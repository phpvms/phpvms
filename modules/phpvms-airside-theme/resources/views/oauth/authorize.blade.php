<x-vms::layouts.account :title="__('oauth.authorized_apps')">
    <x-vms::auth.section as="h1" id="authorize_heading" icon="plugs-connected" :title="$client->name" :description="__('oauth.authorize_request', ['client' => $client->name])">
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
            <form method="post" action="{{ route('passport.authorizations.approve') }}" class="grid">
                @csrf
                <input type="hidden" name="state" value="{{ $request->state }}" />
                <input type="hidden" name="client_id" value="{{ $client->getKey() }}" />
                <input type="hidden" name="auth_token" value="{{ $authToken }}" />
                <x-ts-button submit>{{ __('common.confirm') }}</x-ts-button>
            </form>

            <form method="post" action="{{ route('passport.authorizations.deny') }}" class="grid">
                @csrf
                @method('DELETE')
                <input type="hidden" name="state" value="{{ $request->state }}" />
                <input type="hidden" name="client_id" value="{{ $client->getKey() }}" />
                <input type="hidden" name="auth_token" value="{{ $authToken }}" />
                <x-ts-button submit color="secondary" outline>{{ __('common.cancel') }}</x-ts-button>
            </form>
        </div>
    </x-vms::auth.section>
</x-vms::layouts.account>
