@component('mail::message')
  # {{ __('notifications.mail.admin_user_leave.'.$title) }}

  {{ __('notifications.mail.admin_user_leave.pilot', ['pilot' => $user->ident.' '.$user->name]) }}<br>
  {{ $lastPirepAt ? __('notifications.mail.admin_user_leave.last_pirep', ['date' => show_date($lastPirepAt)]) : __('notifications.mail.admin_user_leave.no_pirep') }}<br>
  {{ $user->lastlogin_at ? __('notifications.mail.admin_user_leave.last_login', ['date' => show_date($user->lastlogin_at)]) : __('notifications.mail.admin_user_leave.never_signed_in') }}

  @component('mail::button', ['url' => \App\Filament\Resources\Users\UserResource::getUrl('edit', ['record' => $user])])
    {{ __('notifications.mail.admin_user_leave.view_pilot') }}
  @endcomponent

  {{ $airline }}
@endcomponent
