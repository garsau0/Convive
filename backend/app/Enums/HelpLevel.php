<?php

namespace App\Enums;

enum HelpLevel: string
{
    case Uncomfortable = 'uncomfortable';
    case Scared = 'scared';
    case Urgent = 'urgent';

    public function isHigherThan(self $other): bool
    {
        return $this->weight() > $other->weight();
    }

    private function weight(): int
    {
        return match ($this) {
            self::Uncomfortable => 1,
            self::Scared => 2,
            self::Urgent => 3,
        };
    }
}
