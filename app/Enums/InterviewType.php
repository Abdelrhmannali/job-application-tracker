<?php

namespace App\Enums;

enum InterviewType: string
{
    case Phone = 'phone';
    case Technical = 'technical';
    case Onsite = 'onsite';
    case Hr = 'hr';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Phone => 'Phone screen',
            self::Technical => 'Technical interview',
            self::Onsite => 'On-site interview',
            self::Hr => 'HR interview',
            self::Other => 'Other',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
