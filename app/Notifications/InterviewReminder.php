<?php

namespace App\Notifications;

use App\Models\Interview;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InterviewReminder extends Notification
{
    use Queueable;

    public function __construct(public readonly Interview $interview) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $interview = $this->interview;
        $application = $interview->application;
        $company = $application?->company;

        $message = (new MailMessage)
            ->subject(sprintf(
                'Interview coming up: %s at %s',
                $application?->role ?? 'your application',
                $company?->name ?? 'the company',
            ))
            ->greeting('Hello '.$notifiable->name.',')
            ->line(sprintf(
                'Your %s interview for %s at %s is scheduled for %s.',
                $interview->type->label(),
                $application?->role ?? 'your application',
                $company?->name ?? 'the company',
                $interview->scheduled_at->toDayDateTimeString(),
            ));

        if ($interview->location !== null) {
            $message->line('Location: '.$interview->location);
        }

        return $message
            ->line('Good luck.')
            ->salutation('Job Application Tracker');
    }
}
