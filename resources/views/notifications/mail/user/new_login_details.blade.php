@component('mail::message')
  {{ __('notifications.mail.new_login_details.intro', ['app' => config('app.name')]) }}

  {{ __('notifications.mail.new_login_details.do_not_share') }} <br/>
  <strong>{{ __('notifications.mail.new_login_details.email') }}</strong> {{ $user->email }}<br/>
  <strong>{{ __('notifications.mail.new_login_details.password') }}</strong> {{ $newpw }}<br/><br/>

  {{ __('notifications.mail.new_login_details.ready') }}<br/>
  {{ __('notifications.mail.new_login_details.reset_password') }}

  @component('mail::button', ['url' => url('/login')])
    {{ __('notifications.mail.new_login_details.button') }}
  @endcomponent

  {{ __('notifications.mail.thanks') }}<br/>
  {{ __('notifications.mail.management', ['app' => config('app.name')]) }}
@endcomponent
