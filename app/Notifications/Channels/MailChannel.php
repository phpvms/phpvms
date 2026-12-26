<?php

namespace App\Notifications\Channels;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

// A model deleted before the job runs drops the mail, not a row in failed_jobs
#[DeleteWhenMissingModels]
trait MailChannel
{
    protected $mailSubject;

    protected $mailTemplate;

    protected $mailTemplateArgs;

    /**
     * Set the arguments for the toMail() method
     *
     * @param string $subject  Email subject
     * @param string $template Markdown template to use
     * @param array  $args     Arguments to pass to the template
     */
    public function setMailable(string $subject, string $template, array $args): void
    {
        $this->mailSubject = $subject;
        $this->mailTemplate = $template;
        $this->mailTemplateArgs = array_map(
            fn (mixed $arg): mixed => $arg instanceof Model ? new QueuedModel($arg) : $arg,
            $args
        );
    }

    /**
     * Get the subject when the mail is built. A queued notification overrides
     * this to translate its subject in the same locale as its template.
     */
    protected function mailSubject(): string
    {
        return $this->mailSubject;
    }

    /**
     * Get the mail representation of the notification.
     *
     * @param  mixed       $notifiable
     * @return MailMessage
     */
    public function toMail($notifiable)
    {
        return new MailMessage()
            ->from(config('mail.from.address', 'no-reply@phpvms.net'), config('mail.from.name'))
            ->subject($this->mailSubject())
            ->markdown($this->mailTemplate, array_map(
                fn (mixed $arg): mixed => $arg instanceof QueuedModel ? $arg->value : $arg,
                $this->mailTemplateArgs
            ));
    }
}
