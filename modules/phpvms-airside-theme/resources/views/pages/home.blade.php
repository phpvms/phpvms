{{--
  An authored Home: the landing shell around the same section renderer every
  page uses. The stock hero, stories and news cards are not repeated here --
  the author chose what the page contains.
--}}
<x-vms::layouts.landing :title="$page->name">
  <x-page-sections :page="$page" :preview="$preview ?? false" />
</x-vms::layouts.landing>
