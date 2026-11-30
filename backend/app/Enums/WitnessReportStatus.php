<?php

namespace App\Enums;

enum WitnessReportStatus: string
{
    case New = 'new';
    case Reviewed = 'reviewed';
    case Dismissed = 'dismissed';
}
