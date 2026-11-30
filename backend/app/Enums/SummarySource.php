<?php

namespace App\Enums;

enum SummarySource: string
{
    case Llm = 'llm';
    case Rules = 'rules';
}
