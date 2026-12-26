@component('mail::message')
  # {{ __('notifications.mail.pilot_id_range.title') }}

  {{ __('notifications.mail.pilot_id_range.capacity', ['start' => $range_start, 'end' => $range_end, 'percent' => round($utilization)]) }}

  {{ __('notifications.mail.pilot_id_range.in_use', ['taken' => $taken, 'total' => $total]) }}

  {{ config('app.name') }}
@endcomponent
