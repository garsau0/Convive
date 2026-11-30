<?php

namespace App\Enums;

enum ZoneAlertStatus: string
{
    case Pending = 'pending';
    case OnTheWay = 'on_the_way';
    case Resolved = 'resolved';
}
