@component('mail::message')
  # {{ __('notifications.mail.pirep_accepted.title') }}

  {{ __('notifications.mail.pirep_accepted.body') }}

  @component('mail::button', ['url' => route('frontend.pireps.show', [$pirep->id])])
    {{ __('pireps.view_pirep') }}
  @endcomponent

  {{ __('notifications.mail.thanks') }}<br>
  {{ config('app.name') }}
@endcomponent
