<?php

namespace App\Enums;

enum AttentionLevel: string
{
    case None = 'none';
    case Watch = 'watch';
    case Priority = 'priority';
}
