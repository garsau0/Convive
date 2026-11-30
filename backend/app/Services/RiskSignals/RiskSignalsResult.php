<?php

namespace App\Services\RiskSignals;

use App\Enums\AttentionLevel;

final readonly class RiskSignalsResult
{
    /**
     * @param  array<string, RuleOutcome>  $rules
     */
    public function __construct(
        public int|string $studentId,
        public AttentionLevel $level,
        public string $explanation,
        public string $coverage,
        public array $rules,
        public string $evaluatedAt,
    ) {}
}
