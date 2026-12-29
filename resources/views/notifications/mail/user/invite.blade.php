@component('mail::message')
  # {{ __('notifications.mail.invite.title', ['app' => $airline]) }}

  {{ __('notifications.mail.invite.body') }}

  @component('mail::button', ['url' => $invite->link])
    {{ __('notifications.mail.invite.button') }}
  @endcomponent

  {{ __('notifications.mail.thanks') }}<br>
  {{ __('notifications.mail.management', ['app' => $airline]) }}
@endcomponent
