@component('mail::message')
  # {{ $news->subject }}

  {!! $news->body !!}

  {{ __('notifications.mail.thanks') }}<br>
  {{ config('app.name') }}
@endcomponent
