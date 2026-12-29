@component('mail::message')
  # {{ $news->subject }}

  {!! $news->body !!}

  {{ __('notifications.mail.thanks') }}<br>
  {{ $airline }}
@endcomponent
