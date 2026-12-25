{{-- The picker popup, once for every bar on the page: it is the same for all of them. --}}
@if (($viewer = auth()->user())?->state === \App\Enums\UserState::ACTIVE)
    <template id="vms-reaction-picker">{!! app(\App\Features\Reactions\Queries\ReactionSummaries::class)->picker($viewer) !!}</template>
@endif
{{-- One timer for every reaction bar on the page, so they refresh in one request, and only while one is on screen. --}}
<div hidden x-data="{
    timer: null,
    init() {
        this.timer = setInterval(() => {
            const bars = [...document.querySelectorAll('[data-reaction-key]')];
            const onScreen = (bar) => {
                const box = bar.parentElement.getBoundingClientRect();

                return bar.parentElement.getClientRects().length > 0 && box.bottom >= 0 && box.top < window.innerHeight;
            };

            if (! document.hidden && bars.some(onScreen)) {
                Livewire.dispatch('reactions-poll', { keys: bars.map((bar) => bar.dataset.reactionKey) });
            }
        }, 30000);
    },
    destroy() {
        clearInterval(this.timer);
    },
}"></div>
