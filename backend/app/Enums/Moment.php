<?php

namespace App\Enums;

enum Moment: string
{
    case Arrival = 'arrival';
    case AfterBreak = 'after_break';
    case Other = 'other';
}
