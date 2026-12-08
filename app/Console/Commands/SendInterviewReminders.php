<?php

namespace App\Console\Commands;

use App\Models\Interview;
use App\Notifications\InterviewReminder;
use Illuminate\Console\Command;

class SendInterviewReminders extends Command
{
    /**
     * @var string
     */
    protected $signature = 'interviews:remind {--hours=24 : How far ahead to look for interviews}';

    /**
     * @var string
     */
    protected $description = 'Email the owner of an application about interviews coming up';

    public function handle(): int
    {
        $hours = max((int) $this->option('hours'), 1);

        $interviews = Interview::query()
            ->with(['application.company', 'application.user'])
            ->where('completed', false)
            ->whereNull('reminded_at')
            ->whereBetween('scheduled_at', [now(), now()->addHours($hours)])
            ->orderBy('scheduled_at')
            ->get();

        $sent = 0;

        foreach ($interviews as $interview) {
            $user = $interview->application?->user;

            if ($user === null) {
                continue;
            }

            $user->notify(new InterviewReminder($interview));

            $interview->forceFill(['reminded_at' => now()])->save();

            $sent++;
        }

        $this->info("Sent {$sent} interview reminder(s).");

        return self::SUCCESS;
    }
}
