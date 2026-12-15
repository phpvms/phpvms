{{-- The owner's Settings tab: the profile form and connected accounts. Only index.blade.php includes it, for the pilot's own profile. Variables: $profile (ProfileData), $profileEdit (ProfileEditData). --}}
<div class="grid gap-10">
    <livewire:profile::profile-edit />

    @if (count($profileEdit->connections))
        <x-ts-card aria-label="Connected accounts">
            <x-slot:header>
        <div class="grid gap-0.5"><h2 class="text-sm font-semibold">{{ 'Connected accounts' }}</h2><p class="text-xs font-normal text-dark-500 dark:text-dark-400">{{ 'Sign in to phpvms with an external account.' }}</p></div>
    </x-slot:header>
            <ul class="grid gap-3">
                @foreach ($profileEdit->connections as $connection)
                    <li class="flex flex-wrap items-center justify-between gap-3">
                        <div class="grid gap-1">
                            <span class="text-[13px] font-medium">{{ $connection->displayName }}</span>
                            <span class="flex flex-wrap items-center gap-2">
                                <x-ts-badge :color="$connection->linked ? 'green' : 'slate'" light :text="$connection->linked ? 'Connected' : 'Not connected'" />
                                @if ($connection->providerUserId)
                                    <span class="font-mono text-xs">{{ $connection->providerUserId }}</span>
                                @endif
                            </span>
                        </div>

                        @if ($connection->linked)
                            <form method="post" action="{{ route('oauth.unlink', ['provider' => $connection->connectionId]) }}">
                                @csrf
                                @method('DELETE')
                                <x-ts-button sm outline color="red" type="button" data-prompt="{{ 'Unlink '.$connection->displayName.'?' }}" data-confirm="Unlink" data-keep="Keep" x-on:click="$tsui.interaction('dialog').wireable().question($escapeHtml($el.dataset.prompt)).confirm($el.dataset.confirm, () => $el.closest('form').submit()).cancel($el.dataset.keep).send()">Unlink</x-ts-button>
                            </form>
                        @elseif ($connection->linkable)
                            <x-ts-button sm outline href="{{ url('/oauth/'.rawurlencode($connection->connectionId).'/redirect?intent=link') }}">Link</x-ts-button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ts-card>
    @endif

</div>
