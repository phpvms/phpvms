{{-- One timer for every reaction bar on the page, so they refresh in one request, and only while one is on screen. --}}
<div hidden x-data="{
    timer: null,
    init() {
        this.timer = setInterval(() => {
            const bars = [...document.querySelectorAll('[data-reaction-key]')];
            const onScreen = (bar) => {
                const box = bar.parentElement.getBoundingClientRect();

                return box.height > 0 && box.bottom > 0 && box.top < window.innerHeight;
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
