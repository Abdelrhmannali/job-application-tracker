<?php

namespace Tests\Unit;

use App\Enums\ApplicationStatus;
use PHPUnit\Framework\TestCase;

class ApplicationStatusTest extends TestCase
{
    public function test_active_statuses_are_not_closed(): void
    {
        foreach (ApplicationStatus::active() as $status) {
            $this->assertTrue($status->isActive());
            $this->assertFalse($status->isClosed());
        }
    }

    public function test_rejected_and_withdrawn_are_closed(): void
    {
        $this->assertTrue(ApplicationStatus::Rejected->isClosed());
        $this->assertTrue(ApplicationStatus::Withdrawn->isClosed());
    }

    public function test_every_status_has_a_label(): void
    {
        foreach (ApplicationStatus::cases() as $status) {
            $this->assertNotSame('', $status->label());
        }
    }

    public function test_the_stored_values_are_stable(): void
    {
        $this->assertSame(
            ['applied', 'screening', 'interview', 'offer', 'rejected', 'withdrawn'],
            ApplicationStatus::values()
        );
    }
}
