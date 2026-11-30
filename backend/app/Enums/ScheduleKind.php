<?php

namespace App\Enums;

enum ScheduleKind: string
{
    case Lesson = 'class';
    case Recess = 'break';
    case Lunch = 'lunch';
    case Entry = 'entry';
    case Departure = 'exit';
    case Other = 'other';
}
