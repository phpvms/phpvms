<x-vms::layouts.account :title="__('auth.verify.title')">
    <x-vms::auth.section as="h1" id="verify_heading" icon="envelope-simple" :title="__('auth.verify.title')">
        @if (session('resent'))
            <x-ts-alert color="green" light shadowless role="status">{{ __('auth.verify.resent') }}</x-ts-alert>
        @endif

        <p class="text-sm">{{ __('airside.auth.verify_hint') }}</p>

        <form method="POST" action="{{ route('verification.resend') }}">
            @csrf
            <x-ts-button submit block>{{ __('airside.auth.verify_send') }}</x-ts-button>
        </form>
    </x-vms::auth.section>
</x-vms::layouts.account>
