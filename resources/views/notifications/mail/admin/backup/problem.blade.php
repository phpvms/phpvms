@component('mail::message')
# {{ $title }}

{{ $reason }}

{{ config('app.name') }}
@endcomponent
