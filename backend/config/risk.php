<?php

return [
    'timezone' => env('RISK_TIMEZONE', 'Europe/Madrid'),
    'rules' => [
        'r1' => ['days' => 5, 'minimum_recorded_days' => 3, 'threshold' => 3],
        'r2' => [
            'recent_days' => 14, 'baseline_days' => 28, 'minimum_samples' => 5,
            'minimum_baseline_samples' => 8, 'change_threshold' => 0.25,
        ],
        'r3' => ['days' => 7, 'threshold' => 2],
        'r4' => ['days' => 14, 'threshold' => 2],
        'r5' => ['days' => 4, 'minimum_history_days' => 10, 'absence_threshold' => 4],
        'r6' => ['days' => 14, 'threshold' => 3],
        'r7' => [
            'recent_days' => 7, 'baseline_days' => 28, 'minimum_baseline_access_days' => 5,
            'prior_regular_days_per_week' => 4,
        ],
        'r8' => [
            'recent_days' => 14, 'baseline_days' => 28, 'minimum_due_delta' => 3,
            'minimum_grade_samples' => 3, 'submission_rate_drop' => 0.30,
            'grade_drop_points' => 10,
        ],
    ],
];
