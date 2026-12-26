@component('mail::message')
  # {{ __('notifications.mail.pirep_rejected.title') }}

  {{ __('notifications.mail.pirep_rejected.body') }}
  @if($pirep->comments->count() > 0)
    ## {{ trans_choice('pireps.comment', 2) }}
    @foreach($pirep->comments as $comment)
      - {{ $comment->comment }}
    @endforeach
  @endif 
  @component('mail::button', ['url' => route('frontend.pireps.show', [$pirep->id])])
    {{ __('pireps.view_pirep') }}
  @endcomponent

  {{ __('notifications.mail.thanks') }}<br>
  {{ config('app.name') }}
@endcomponent