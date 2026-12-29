<x-vms::layouts.account :title="__('auth.oauth_not_linked_title')">
    <x-vms::auth.section as="h1" id="oauth_unknown_heading" icon="link-break" :title="__('auth.oauth_not_linked_title')" :description="__('auth.oauth_not_linked_message', ['provider' => $connection->display_name])">
        @if ($verifiedEmailMatch)
            <x-ts-alert color="primary" light shadowless role="status">{{ __('auth.oauth_verified_email_match', ['email' => $pending['email']]) }}</x-ts-alert>
        @endif

        <div class="grid gap-2">
            @if ($registrationAvailable)
                <form method="post" action="{{ route('oauth.register', ['provider' => $connection->connection_id]) }}" class="grid">
                    @csrf
                    <x-ts-button submit block>{{ __('auth.oauth_create_pilot') }}</x-ts-button>
                </form>
            @endif

            @if ($connection->linking_enabled)
                <form method="post" action="{{ route('oauth.link', ['provider' => $connection->connection_id]) }}" class="grid">
                    @csrf
                    <x-ts-button submit block color="secondary" outline>{{ __('auth.oauth_link_existing') }}</x-ts-button>
                </form>
            @endif
        </div>
    </x-vms::auth.section>

    <x-slot:footer>
        <form method="post" action="{{ route('oauth.cancel') }}">
            @csrf
            <x-ts-button submit flat sm>{{ __('auth.oauth_cancel') }}</x-ts-button>
        </form>
    </x-slot:footer>
</x-vms::layouts.account>
