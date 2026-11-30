<?php

namespace App\Enums;

enum ZoneType: string
{
    case Playground = 'playground';
    case Corridor = 'corridor';
    case Toilet = 'toilet';
    case Canteen = 'canteen';
    case Classroom = 'classroom';
    case Entrance = 'entrance';
    case Other = 'other';
}
