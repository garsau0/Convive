<?php

namespace App\Services\RiskSignals;

enum RuleStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Insufficient = 'insufficient';
    case NotApplicable = 'not_applicable';
}
