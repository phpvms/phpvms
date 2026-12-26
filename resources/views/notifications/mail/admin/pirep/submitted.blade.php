@component('mail::message')
  # {{ __('notifications.mail.pirep_submitted.title') }}

  {{ __('notifications.mail.pirep_submitted.body', ['pilot' => $pirep->user->ident.' '.$pirep->user->name]) }}

  @component('mail::button', ['url' => \App\Filament\Resources\Pireps\PirepResource::getUrl('edit', ['record' => $pirep])])
    {{ __('pireps.view_pirep') }}
  @endcomponent

  {{ __('notifications.mail.thanks') }}<br>
  {{ config('app.name') }}
@endcomponent
