@component('mail::message')
  # {{ __('notifications.mail.thanks_for_signing_up', ['name' => $user->name]) }}

  {{ __('notifications.mail.user_pending.body') }}

  {{ __('notifications.mail.thanks') }}<br>
  {{ __('notifications.mail.management', ['app' => config('app.name')]) }}
@endcomponent
