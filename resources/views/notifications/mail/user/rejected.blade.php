@component('mail::message')
  # {{ __('notifications.mail.user_rejected.title', ['name' => $user->name]) }}

  {{ __('notifications.mail.user_rejected.body') }}

  {{ __('notifications.mail.thanks') }}<br>
  {{ __('notifications.mail.management', ['app' => config('app.name')]) }}
@endcomponent
