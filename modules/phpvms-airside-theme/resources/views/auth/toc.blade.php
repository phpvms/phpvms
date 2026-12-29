{{-- The terms and conditions inside the registration form; focusable so the keyboard can scroll it. --}}
<div role="region" aria-labelledby="register_terms" tabindex="0"
    class="vms-prose h-40 max-w-none overflow-y-auto rounded-md bg-gray-100 p-3 text-xs leading-relaxed text-pretty ring-1 ring-gray-200 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-600 dark:bg-dark-900 dark:ring-dark-600/50 [&_.vms-landing-copy]:p-0 [&_.vms-prose]:max-w-none [&_.vms-prose]:text-xs [&_:is(h1,h2,h3,h4,h5,h6)]:text-[13px]">
    @include('terms.content')
</div>
