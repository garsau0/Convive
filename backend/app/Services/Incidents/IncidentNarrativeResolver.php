<?php

namespace App\Services\Incidents;

use App\Models\ScheduleSlot\ScheduleSlot;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\Zone\Zone;
use App\Services\OpenRouter\IncidentInterpreter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class IncidentNarrativeResolver
{
    /**
     * @param  array<string, list<int>>  $mentions
     * @return array{now:string,timezone:string,zones:list<string>,incident_types:list<string>,school_schedule:list<array{starts_at:string,ends_at:string,kind:string,title:string,zone:?string}>,recess_slots:list<array{starts_at:string,ends_at:string,zone:?string}>,participant_groups:array<string,list<string>>}
     */
    public function modelContext(array $mentions, User $user, ?CarbonImmutable $referenceAt = null): array
    {
        $studentIds = collect($mentions)->flatten()->unique()->values();
        $groupsByStudent = Student::query()
            ->visibleTo($user)
            ->whereKey($studentIds)
            ->get(['id', 'group'])
            ->keyBy('id');
        $participantGroups = [];

        foreach ($mentions as $reference => $ids) {
            $participantGroups[$reference] = collect($ids)
                ->map(fn (int $id): ?string => $groupsByStudent->get($id)?->group)
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        $schoolSchedule = ScheduleSlot::query()
            ->leftJoin('zones', 'zones.id', '=', 'schedule_slots.zone_id')
            ->select('schedule_slots.starts_at', 'schedule_slots.ends_at', 'zones.name as zone')
            ->addSelect('schedule_slots.kind', 'schedule_slots.title')
            ->distinct()
            ->orderBy('schedule_slots.starts_at')
            ->get()
            ->map(fn (object $slot): array => [
                'starts_at' => $slot->starts_at,
                'ends_at' => $slot->ends_at,
                'kind' => $slot->kind,
                'title' => $slot->title,
                'zone' => $slot->zone,
            ])
            ->all();
        $recessSlots = collect($schoolSchedule)
            ->where('kind', 'break')
            ->map(fn (array $slot): array => [
                'starts_at' => $slot['starts_at'],
                'ends_at' => $slot['ends_at'],
                'zone' => $slot['zone'],
            ])
            ->values()
            ->all();

        return [
            'now' => ($referenceAt ?? CarbonImmutable::now(config('app.school_timezone')))->toIso8601String(),
            'timezone' => config('app.school_timezone'),
            'zones' => Zone::query()->orderBy('name')->pluck('name')->values()->all(),
            'incident_types' => IncidentInterpreter::TYPES,
            'school_schedule' => $schoolSchedule,
            'recess_slots' => $recessSlots,
            'participant_groups' => $participantGroups,
        ];
    }

    /**
     * @return array{masked: string, mentions: array<string, list<int>>, originals: array<string, string>, fuzzy_refs:list<string>}
     */
    public function maskStudents(string $narrative, User $user): array
    {
        $students = Student::query()->visibleTo($user)->get(['id', 'display_name', 'group']);
        $names = $students->flatMap(fn (Student $student): array => [
            ['name' => $student->display_name, 'student' => $student],
            ['name' => Str::of($student->display_name)->before(' ')->toString(), 'student' => $student],
        ])->filter(fn (array $candidate): bool => mb_strlen($candidate['name']) > 1)
            ->sortByDesc(fn (array $candidate): int => mb_strlen($candidate['name']))
            ->values();

        $masked = $narrative;
        $mentions = [];
        $originals = [];
        $fuzzyReferences = [];

        foreach ($names as $candidate) {
            $pattern = $this->namePattern($candidate['name']);
            if (! preg_match($pattern, $masked, $matches)) {
                continue;
            }

            $mention = $matches[0];
            $reference = 'ALUMNO_'.(count($mentions) + 1);
            $matchingStudents = $students->filter(fn (Student $student): bool => $this->sameName($student->display_name, $candidate['name']) ||
                $this->sameName(Str::of($student->display_name)->before(' ')->toString(), $candidate['name'])
            );
            $mentions[$reference] = $matchingStudents->pluck('id')->unique()->values()->all();
            $originals[$reference] = $mention;
            $masked = preg_replace($pattern, $reference, $masked) ?? $masked;
        }

        preg_match_all('/(?<![\pL])[\pL]+(?![\pL])/u', $masked, $tokens, PREG_OFFSET_CAPTURE);
        $fuzzyMatches = [];
        foreach ($tokens[0] as [$token, $offset]) {
            $normalizedToken = $this->normalize($token);
            if (str_starts_with($normalizedToken, 'alumno')) {
                continue;
            }

            $matchingStudents = $students->filter(function (Student $student) use ($normalizedToken): bool {
                $firstName = $this->normalize(Str::of($student->display_name)->before(' ')->toString());

                return mb_strlen($firstName) >= 4
                    && $this->oneSpellingChangeAway($normalizedToken, $firstName);
            });

            if ($matchingStudents->isEmpty()) {
                continue;
            }

            $reference = 'ALUMNO_'.(count($mentions) + 1);
            $mentions[$reference] = $matchingStudents->pluck('id')->unique()->values()->all();
            $originals[$reference] = $token;
            $fuzzyReferences[] = $reference;
            $fuzzyMatches[] = ['offset' => $offset, 'length' => strlen($token), 'reference' => $reference];
        }

        usort($fuzzyMatches, fn (array $left, array $right): int => $right['offset'] <=> $left['offset']);
        foreach ($fuzzyMatches as $match) {
            $masked = substr_replace($masked, $match['reference'], $match['offset'], $match['length']);
        }

        return [
            'masked' => $masked,
            'mentions' => $mentions,
            'originals' => $originals,
            'fuzzy_refs' => $fuzzyReferences,
        ];
    }

    /**
     * @param  Collection<int, Zone>  $zones
     */
    public function matchZone(?string $location, Collection $zones): ?Zone
    {
        if (blank($location)) {
            return null;
        }

        $matches = $zones->filter(fn (Zone $zone): bool => str_contains($this->normalize($location), $this->normalize($zone->name)) ||
            str_contains($this->normalize($zone->name), $this->normalize($location))
        );

        return $matches->count() === 1 ? $matches->first() : null;
    }

    public function isZoneMentioned(string $narrative, ?Zone $zone): bool
    {
        return $zone !== null && str_contains($this->normalize($narrative), $this->normalize($zone->name));
    }

    /**
     * @param  list<array{starts_at:string,ends_at:string,zone:?string}>  $recessSlots
     * @return array{value:string,estimated:bool,label:string}
     */
    public function resolveMoment(
        string $narrative,
        ?string $temporalReference,
        bool $ongoing,
        array $recessSlots,
        ?CarbonImmutable $referenceAt = null,
    ): array {
        $timezone = config('app.school_timezone');
        $now = ($referenceAt ?? CarbonImmutable::now($timezone))->setTimezone($timezone);
        $narrativeText = mb_strtolower($narrative);
        $reference = mb_strtolower(($temporalReference ?? '').' '.$narrativeText);

        $hasExplicitDate = false;
        if (preg_match('/(?<!\d)(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})(?!\d)/u', $narrativeText, $dateParts)
            && checkdate((int) $dateParts[2], (int) $dateParts[1], (int) $dateParts[3])) {
            $date = $now->setDate((int) $dateParts[3], (int) $dateParts[2], (int) $dateParts[1]);
            $hasExplicitDate = true;
        } elseif (preg_match('/(?<!\d)(\d{4})-(\d{1,2})-(\d{1,2})(?!\d)/u', $narrativeText, $dateParts)
            && checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1])) {
            $date = $now->setDate((int) $dateParts[1], (int) $dateParts[2], (int) $dateParts[3]);
            $hasExplicitDate = true;
        } else {
            $date = preg_match('/\bayer\b/u', $narrativeText)
                || (! preg_match('/\bhoy\b/u', $narrativeText) && preg_match('/\bayer\b/u', (string) $temporalReference))
                ? $now->subDay() : $now;
        }

        if (preg_match('/(?<!\d)([01]?\d|2[0-3]):([0-5]\d)(?!\d)/u', $narrativeText, $timeParts)) {
            $resolved = $date->setTime((int) $timeParts[1], (int) $timeParts[2]);
            $estimated = ! $hasExplicitDate && ! preg_match('/\b(ayer|hoy)\b/u', $narrativeText);

            return ['value' => $resolved->format('Y-m-d\TH:i'), 'estimated' => $estimated, 'label' => ($estimated ? 'Propuesta · ' : '').$resolved->format('d/m/Y H:i')];
        }

        if ($hasExplicitDate) {
            $time = preg_match('/\b(recreo|descanso)\b/u', $narrativeText)
                ? ($this->recessTime($recessSlots) ?? $now->format('H:i'))
                : $now->format('H:i');
            $resolved = CarbonImmutable::parse($date->toDateString().' '.$time, $timezone);

            return ['value' => $resolved->format('Y-m-d\TH:i'), 'estimated' => true, 'label' => 'Propuesta · '.$resolved->format('d/m/Y H:i')];
        }

        if (preg_match('/\b(ayer|hoy)\b(?:\s+a\s+(?:las\s+)?(\d{1,2}):(\d{2}))?/u', $narrativeText, $matches)
            && isset($matches[2], $matches[3])) {
            $date = $matches[1] === 'ayer' ? $now->subDay() : $now;
            $resolved = $date->setTime((int) $matches[2], (int) $matches[3]);

            return ['value' => $resolved->format('Y-m-d\TH:i'), 'estimated' => false, 'label' => $resolved->format('d/m/Y H:i')];
        }

        $explicitNow = preg_match('/\b(ahora|en este momento|se están|están discutiendo|están peleando|pelean|discuten)\b/u', $narrativeText);
        if ($ongoing || $explicitNow) {
            return [
                'value' => $now->format('Y-m-d\TH:i'),
                'estimated' => ! $explicitNow,
                'label' => ($explicitNow ? 'Ahora · ' : 'Propuesta · ').$now->format('d/m/Y H:i'),
            ];
        }

        if (preg_match('/\b(ayer|recreo|descanso)\b/u', $reference)) {
            $date = preg_match('/\bayer\b/u', $reference) ? $now->subDay() : $now;
            $time = $this->recessTime($recessSlots) ?? $now->format('H:i');
            $resolved = CarbonImmutable::parse($date->toDateString().' '.$time, $timezone);

            return [
                'value' => $resolved->format('Y-m-d\TH:i'),
                'estimated' => true,
                'label' => 'Propuesta · '.$resolved->format('d/m/Y H:i'),
            ];
        }

        if (preg_match('/\bhoy\b/u', $reference)) {
            return [
                'value' => $now->format('Y-m-d\TH:i'),
                'estimated' => true,
                'label' => 'Propuesta · '.$now->format('d/m/Y H:i'),
            ];
        }

        if (preg_match('/\b(acaban de|hace un momento)\b/u', $narrativeText)) {
            return ['value' => $now->format('Y-m-d\TH:i'), 'estimated' => true, 'label' => 'Propuesta · Ahora'];
        }

        return [
            'value' => $now->format('Y-m-d\TH:i'),
            'estimated' => true,
            'label' => 'Propuesta · Ahora',
        ];
    }

    private function namePattern(string $name): string
    {
        $letters = ['a' => '[aáàäâ]', 'e' => '[eéèëê]', 'i' => '[iíìïî]', 'o' => '[oóòöô]', 'u' => '[uúùüû]'];
        $pattern = preg_quote($this->normalize($name), '/');
        $pattern = strtr($pattern, $letters);

        return '/(?<![\pL])'.$pattern.'(?![\pL])/iu';
    }

    private function sameName(string $left, string $right): bool
    {
        return $this->normalize($left) === $this->normalize($right);
    }

    private function normalize(string $value): string
    {
        return mb_strtolower(Str::ascii(trim($value)));
    }

    private function oneSpellingChangeAway(string $left, string $right): bool
    {
        if ($left === $right) {
            return true;
        }

        if (abs(mb_strlen($left) - mb_strlen($right)) > 1) {
            return false;
        }

        if (levenshtein($left, $right) <= 1) {
            return true;
        }

        if (mb_strlen($left) !== mb_strlen($right)) {
            return false;
        }

        for ($index = 0; $index < mb_strlen($left) - 1; $index++) {
            $leftCharacters = mb_str_split($left);
            $rightCharacters = mb_str_split($right);
            [$leftCharacters[$index], $leftCharacters[$index + 1]] = [$leftCharacters[$index + 1], $leftCharacters[$index]];
            if ($leftCharacters === $rightCharacters) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array{starts_at:string,ends_at:string,zone:?string}>  $recessSlots
     */
    private function recessTime(array $recessSlots): ?string
    {
        $slot = $recessSlots[0] ?? null;

        if ($slot === null) {
            return null;
        }

        $start = CarbonImmutable::createFromFormat('H:i', $slot['starts_at']);
        $end = CarbonImmutable::createFromFormat('H:i', $slot['ends_at']);

        if ($start === false || $end === false) {
            return null;
        }

        return $start->addMinutes((int) floor($start->diffInMinutes($end) / 2))->format('H:i');
    }
}
