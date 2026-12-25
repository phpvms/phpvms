{{--
  The pilot's and staff's view of a PIREP's comments: the public thread and the staff one in tabs.
  Variables: $record (the Pirep model).
--}}
<div id="staff-comments" class="vms-pirep-comment-tabs min-w-0 scroll-mt-24">
    <x-ts-tab selected="comments" scroll-on-mobile shadowless paddingless>
        <x-ts-tab.items tab="comments" :title="__('comments.comments')">
            {{-- Picks the tab a link asks for. The tabs are cloaked until Alpine is up, too late for the browser's own jump --}}
            <span hidden
                x-data="{
                    follow() {
                        if (window.location.hash === '#staff-comments') {
                            this.selected = 'staff';
                            setTimeout(() => document.getElementById('staff-comments').scrollIntoView(), 100);
                        } else if (window.location.hash.startsWith('#comment-')) {
                            this.selected = 'comments';
                        }
                    },
                }"
                x-init="follow()"
                x-on:hashchange.window="follow()"
            ></span>
            <div class="pt-4">
                <livewire:comments::comment-thread :pirep="$record" tabbed />
            </div>
        </x-ts-tab.items>

        <x-ts-tab.items tab="staff" :title="__('comments.staff_comments')">
            <div class="pt-4">
                <livewire:comments::staff-thread :pirep="$record" />
            </div>
        </x-ts-tab.items>
    </x-ts-tab>
</div>
