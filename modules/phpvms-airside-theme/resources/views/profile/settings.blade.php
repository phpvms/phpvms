{{-- The owner's Settings tab: the profile form and connected accounts. Only index.blade.php includes it, for the pilot's own profile. Variables: $profile (ProfileData). --}}
<div class="grid gap-10">
    <livewire:profile::profile-edit />

    <livewire:profile::connected-accounts />

</div>
