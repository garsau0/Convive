<?php

namespace App\Services\RiskSignals;

final readonly class RuleOutcome
{
    /**
     * @param  array{start: ?string, end: ?string, label: string}  $period
     * @param  array<string, int|float|string|null>  $counts
     * @param  list<int|string>  $evidence
     * @param  array{available: bool, reason: string}  $coverage
     */
    public function __construct(
        public string $key,
        public RuleStatus $status,
        public string $reason,
        public array $period,
        public array $counts,
        public array $evidence,
        public array $coverage,
        public bool $academic = false,
    ) {}
}
