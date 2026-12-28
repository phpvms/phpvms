@component('mail::message')
  {{ __('notifications.mail.admin_user_registered.title') }}

  {{ __('notifications.mail.admin_user_registered.name', ['name' => $user->name]) }}
  {{ __('notifications.mail.admin_user_registered.email', ['email' => $user->email]) }}
  {{ __('notifications.mail.admin_user_registered.state', ['state' => $user->state->getLabel()]) }}

  {{ config('app.name') }}
@endcomponent
