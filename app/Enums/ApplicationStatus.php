<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Applied = 'applied';
    case Screening = 'screening';
    case Interview = 'interview';
    case Offer = 'offer';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    /**
     * Human readable label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            self::Applied => 'Applied',
            self::Screening => 'Screening',
            self::Interview => 'Interviewing',
            self::Offer => 'Offer',
            self::Rejected => 'Rejected',
            self::Withdrawn => 'Withdrawn',
        };
    }

    /**
     * Statuses that mean the application is still in play.
     *
     * @return array<int, self>
     */
    public static function active(): array
    {
        return [self::Applied, self::Screening, self::Interview, self::Offer];
    }

    public function isActive(): bool
    {
        return in_array($this, self::active(), true);
    }

    public function isClosed(): bool
    {
        return ! $this->isActive();
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
