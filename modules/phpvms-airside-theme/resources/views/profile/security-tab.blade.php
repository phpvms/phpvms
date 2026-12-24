{{-- The owner's Security tab: password, two-factor and passkeys, API connections (apps and tokens), and API access. Only index.blade.php includes it, for the pilot's own profile. --}}
<div class="grid gap-10">
    <livewire:profile::profile-edit part="password" />

    <livewire:profile::security />

    <livewire:profile::api-connections />
    <livewire:profile::api-access />
</div>
