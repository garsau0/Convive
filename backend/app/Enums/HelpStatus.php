<?php

namespace App\Enums;

enum HelpStatus: string
{
    case Sent = 'sent';
    case Seen = 'seen';
    case OnTheWay = 'on_the_way';
    case Resolved = 'resolved';
    case Cancelled = 'cancelled';

    /**
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Sent, self::Seen, self::OnTheWay];
    }

    public function isOpen(): bool
    {
        return in_array($this, self::open(), true);
    }
}
