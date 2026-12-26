@component('mail::message')
  # {{ __('notifications.mail.thanks_for_signing_up', ['name' => $user->name]) }}

  {{ __('notifications.mail.user_registered.body') }}

  @component('mail::button', ['url' => url('/login')])
    {{ __('notifications.mail.user_registered.button') }}
  @endcomponent

  {{ __('notifications.mail.thanks') }}<br>
  {{ __('notifications.mail.management', ['app' => config('app.name')]) }}
@endcomponent
