{{-- One reaction's picture. Variable: $face (label, alt, image); no image is the upvote arrow. Decorative: the control around it is named. --}}
@if ($face['image'])
    <img src="{{ $face['image'] }}" alt="{{ $face['alt'] }}" aria-hidden="true" width="16" height="16" class="h-4 w-auto max-w-10 min-w-4 object-contain" />
@else
    <x-ts-icon name="phosphor.arrow-fat-up.bold" class="size-4" />
@endif
