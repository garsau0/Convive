<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;

final class DemoFixtures
{
    public const SCHOOL_DAYS = 45;

    public const STUDENTS = [
        'lucas' => 'Lucas', 'sara' => 'Sara', 'hugo' => 'Hugo', 'lucia' => 'Lucía',
        'marc' => 'Marc', 'aitana' => 'Aitana', 'pau' => 'Pau', 'noa' => 'Noa',
        'julia' => 'Júlia', 'iker' => 'Iker', 'carla' => 'Carla', 'elena' => 'Elena',
        'adrian' => 'Adrián', 'nora' => 'Nora', 'leo' => 'Leo', 'vega' => 'Vega', 'dani' => 'Dani',
    ];

    private static ?CarbonImmutable $reference = null;

    public static function today(): CarbonImmutable
    {
        return self::$reference ??= CarbonImmutable::now(config('app.school_timezone'))->startOfDay();
    }

    /** @return list<CarbonImmutable> */
    public static function schoolDays(): array
    {
        $days = [];
        $day = self::today()->subDay();
        while (count($days) < self::SCHOOL_DAYS) {
            if ($day->isWeekday()) {
                $days[] = $day;
            }
            $day = $day->subDay();
        }

        return array_reverse($days);
    }

    public static function day(int $daysAgo): CarbonImmutable
    {
        return self::schoolDays()[self::SCHOOL_DAYS - 1 - $daysAgo];
    }

    /** @return list<int> */
    public static function absenceDays(string $key): array
    {
        if ($key === 'lucas') {
            return [8, 28];
        }
        if ($key === 'carla' || $key === 'vega') {
            return [2];
        }
        $index = array_search($key, array_keys(self::STUDENTS), true);

        return [25 + ($index % 7)];
    }

    /** @return list<int> */
    public static function lateDays(string $key): array
    {
        return in_array($key, ['carla', 'vega'], true) ? [0, 1] : [7, 20];
    }

    public static function isAbsent(string $key, int $daysAgo): bool
    {
        return in_array($daysAgo, self::absenceDays($key), true);
    }
}
