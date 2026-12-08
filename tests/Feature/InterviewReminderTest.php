<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Interview;
use App\Models\User;
use App\Notifications\InterviewReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InterviewReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_reminds_the_owner_about_an_interview_within_the_window(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $interview = $this->interviewFor($user, ['scheduled_at' => now()->addHours(2)]);

        $this->artisan('interviews:remind')
            ->expectsOutput('Sent 1 interview reminder(s).')
            ->assertSuccessful();

        Notification::assertSentTo(
            $user,
            InterviewReminder::class,
            fn (InterviewReminder $notification) => $notification->interview->is($interview),
        );

        $this->assertNotNull($interview->fresh()->reminded_at);
    }

    public function test_it_skips_completed_and_past_interviews(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $this->interviewFor($user, ['scheduled_at' => now()->addHours(2), 'completed' => true]);
        $this->interviewFor($user, ['scheduled_at' => now()->subHours(2)]);

        $this->artisan('interviews:remind')
            ->expectsOutput('Sent 0 interview reminder(s).')
            ->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_it_skips_interviews_beyond_the_window(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $interview = $this->interviewFor($user, ['scheduled_at' => now()->addHours(48)]);

        $this->artisan('interviews:remind')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertNull($interview->fresh()->reminded_at);
    }

    public function test_the_window_can_be_widened(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $interview = $this->interviewFor($user, ['scheduled_at' => now()->addHours(48)]);

        $this->artisan('interviews:remind', ['--hours' => 72])
            ->expectsOutput('Sent 1 interview reminder(s).')
            ->assertSuccessful();

        Notification::assertSentTo($user, InterviewReminder::class);
        $this->assertNotNull($interview->fresh()->reminded_at);
    }

    public function test_an_interview_is_only_reminded_about_once(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $this->interviewFor($user, ['scheduled_at' => now()->addHours(2)]);

        $this->artisan('interviews:remind')->assertSuccessful();
        $this->artisan('interviews:remind')
            ->expectsOutput('Sent 0 interview reminder(s).')
            ->assertSuccessful();

        Notification::assertSentToTimes($user, InterviewReminder::class, 1);
    }

    public function test_each_owner_is_reminded_about_their_own_interview(): void
    {
        Notification::fake();

        $first = User::factory()->create();
        $second = User::factory()->create();

        $firstInterview = $this->interviewFor($first, ['scheduled_at' => now()->addHours(3)]);
        $secondInterview = $this->interviewFor($second, ['scheduled_at' => now()->addHours(5)]);

        $this->artisan('interviews:remind')
            ->expectsOutput('Sent 2 interview reminder(s).')
            ->assertSuccessful();

        Notification::assertSentTo($first, InterviewReminder::class, fn (InterviewReminder $notification) => $notification->interview->is($firstInterview));
        Notification::assertSentTo($second, InterviewReminder::class, fn (InterviewReminder $notification) => $notification->interview->is($secondInterview));
    }

    public function test_the_reminder_names_the_role_company_and_time(): void
    {
        $user = User::factory()->create(['name' => 'Abdelrhman Ali']);
        $company = Company::factory()->for($user)->create(['name' => 'Acme Corp']);
        $application = Application::factory()->for($user)->for($company)->create(['role' => 'Backend Engineer']);
        $interview = Interview::factory()->for($application)->create([
            'scheduled_at' => now()->addDay(),
            'location' => 'Google Meet',
        ]);

        $mail = (new InterviewReminder($interview))->toMail($user);

        $this->assertSame('Interview coming up: Backend Engineer at Acme Corp', $mail->subject);
        $this->assertContains('Location: Google Meet', $mail->introLines);
        $this->assertSame('Hello Abdelrhman Ali,', $mail->greeting);
        $this->assertStringContainsString('is scheduled for', implode(' ', $mail->introLines));
    }

    private function interviewFor(User $user, array $attributes = []): Interview
    {
        $company = Company::factory()->for($user)->create();
        $application = Application::factory()->for($user)->for($company)->create();

        return Interview::factory()->for($application)->create($attributes);
    }
}
