<?php

namespace App\Livewire\Zones;

use App\Enums\UserRole;
use App\Enums\ZoneType;
use App\Models\Incident\Incident;
use App\Models\Zone\Zone;
use App\Models\ZoneAlert\ZoneAlert;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Component;

class Overview extends Component
{
    public string $fromDate = '';

    public string $toDate = '';

    public string $source = 'all';

    public string $selectedZoneId = 'all';

    public function mount(): void
    {
        $this->authorizeAccess();
        $today = CarbonImmutable::now(config('app.school_timezone'))->toDateString();
        $this->fromDate = CarbonImmutable::parse($today)->subDays(29)->toDateString();
        $this->toDate = $today;
    }

    public function updated(): void
    {
        $this->validateFilters();
    }

    public function selectZone(string $id): void
    {
        $this->authorizeAccess();
        abort_unless($id === 'all' || ctype_digit($id), 404);
        abort_unless($id === 'all' || Zone::query()->whereKey((int) $id)->exists(), 404);
        $this->selectedZoneId = $id;
    }

    public function render(): View
    {
        $this->authorizeAccess();
        $this->validateFilters();

        $timezone = config('app.school_timezone');
        $from = CarbonImmutable::parse($this->fromDate, $timezone)->startOfDay()->utc();
        $toExclusive = CarbonImmutable::parse($this->toDate, $timezone)->addDay()->startOfDay()->utc();
        $zones = Zone::query()->orderBy('name')->get(['id', 'code', 'name', 'type']);
        $matrix = $this->emptyMatrix($zones);
        $outsideCounts = ['incident' => 0, 'zone_alert' => 0];

        foreach ($this->incidents($from, $toExclusive)->get(['id', 'zone_id', 'occurred_at']) as $record) {
            $this->record($matrix, $outsideCounts, $record->zone_id, $record->occurred_at, 'incident');
        }

        foreach ($this->zoneAlerts($from, $toExclusive)->get(['id', 'zone_id', 'triggered_at']) as $record) {
            $this->record($matrix, $outsideCounts, $record->zone_id, $record->triggered_at, 'zone_alert');
        }

        $mapZones = $this->withTotals($this->mapZones($zones, $matrix));
        $cellMax = $this->cellMax($mapZones);
        $zoneMax = max([0, ...array_column(array_column($mapZones, 'totals'), 'total')]);
        $selectedZoneId = $this->selectedZoneId;
        if ($selectedZoneId !== 'all' && ! isset($matrix[(int) $selectedZoneId])) {
            $selectedZoneId = 'all';
            $this->selectedZoneId = 'all';
        }

        return view('livewire.zones.overview', [
            'mapZones' => $mapZones,
            'mapData' => array_values($mapZones),
            'mapLayout' => $this->mapLayout($zones, $mapZones),
            'selectedZoneId' => $selectedZoneId,
            'outsideCounts' => $outsideCounts,
            'timezone' => $timezone,
            'startLabel' => $this->fromDate,
            'endLabel' => $this->toDate,
            'hours' => range(8, 14),
            'cellMax' => $cellMax,
            'zoneMax' => $zoneMax,
            'heatLegend' => $this->heatLegend($cellMax),
            'zoneHeatLegend' => $this->heatLegend($zoneMax),
            'zoneRanking' => $this->zoneRanking($mapZones),
        ])->layout('layouts.app.sidebar', ['title' => 'Zonas']);
    }

    private function authorizeAccess(): void
    {
        $user = auth()->user();
        abort_unless($user !== null && in_array($user->role, [UserRole::Teacher, UserRole::Coordinator], true), 403);
    }

    private function validateFilters(): void
    {
        $this->validate([
            'fromDate' => ['required', 'date_format:Y-m-d'],
            'toDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:fromDate'],
            'source' => ['required', 'in:all,zone_alert,incident'],
            'selectedZoneId' => ['required', 'regex:/^(all|[0-9]+)$/'],
        ]);

        if ($this->selectedZoneId !== 'all' && ! Zone::query()->whereKey((int) $this->selectedZoneId)->exists()) {
            $this->addError('selectedZoneId', 'Elige una zona disponible.');
        }
    }

    /** @return Builder<Incident> */
    private function incidents(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        $query = Incident::query()
            ->where('occurred_at', '>=', $from)
            ->where('occurred_at', '<', $to);

        if ($this->source !== 'all' && $this->source !== 'incident') {
            $query->whereRaw('1 = 0');
        }

        if (auth()->user()?->isCoordinator()) {
            return $query;
        }

        return $query->whereHas('students', fn (Builder $students): Builder => $students->visibleTo(auth()->user()));
    }

    /** @return Builder<ZoneAlert> */
    private function zoneAlerts(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        $query = ZoneAlert::query()
            ->whereNotNull('zone_id')
            ->whereHas('zone')
            ->where('triggered_at', '>=', $from)
            ->where('triggered_at', '<', $to);

        return $this->source === 'all' || $this->source === 'zone_alert'
            ? $query
            : $query->whereRaw('1 = 0');
    }

    /**
     * @param  Collection<int, Zone>  $zones
     * @return array<int, array<string, mixed>>
     */
    private function emptyMatrix(Collection $zones): array
    {
        $matrix = [];
        foreach ($zones as $zone) {
            $buckets = [];
            foreach (range(8, 14) as $hour) {
                $buckets[$hour] = ['incident' => 0, 'zone_alert' => 0, 'total' => 0];
            }
            $matrix[$zone->id] = [
                'id' => $zone->id,
                'name' => $zone->name,
                'type' => $zone->type->value,
                'type_label' => $this->zoneTypeLabel($zone->type),
                'buckets' => $buckets,
            ];
        }

        return $matrix;
    }

    /**
     * @param  array<int, array<string, mixed>>  $matrix
     * @param  array<string, int>  $outsideCounts
     */
    private function record(array &$matrix, array &$outsideCounts, ?int $zoneId, CarbonInterface|string $at, string $source): void
    {
        $time = CarbonImmutable::parse($at)->timezone(config('app.school_timezone'));
        $hour = $time->hour;
        if ($zoneId === null || ! isset($matrix[$zoneId]) || $hour < 8 || $hour > 14) {
            $outsideCounts[$source]++;

            return;
        }

        $matrix[$zoneId]['buckets'][$hour][$source]++;
        $matrix[$zoneId]['buckets'][$hour]['total']++;
    }

    /**
     * @param  Collection<int, Zone>  $zones
     * @param  array<int, array<string, mixed>>  $matrix
     * @return array<int, array<string, mixed>>
     */
    private function mapZones(Collection $zones, array $matrix): array
    {
        $classrooms = $zones->where('type', ZoneType::Classroom)->values();
        $corridors = $zones->where('type', ZoneType::Corridor)->values();
        $outdoors = $zones->where('type', ZoneType::Playground)->values();
        $otherIndoor = $zones->reject(fn (Zone $zone): bool => in_array($zone->type, [ZoneType::Classroom, ZoneType::Corridor, ZoneType::Playground], true))->values();
        $positions = [];
        foreach ($classrooms as $index => $zone) {
            $positions[$zone->id] = ['x' => 40 + ($index % 4) * 260, 'y' => 42 + intdiv($index, 4) * 145, 'width' => 260, 'height' => 145];
        }
        $hallY = 42 + max(1, (int) ceil($classrooms->count() / 4)) * 145;
        foreach ($corridors as $index => $zone) {
            $positions[$zone->id] = ['x' => 40 + $index * (1040 / max(1, $corridors->count())), 'y' => $hallY, 'width' => 1040 / max(1, $corridors->count()), 'height' => 82];
        }
        $otherY = $hallY + 82;
        foreach ($otherIndoor as $index => $zone) {
            $positions[$zone->id] = ['x' => 40 + ($index % 4) * 260, 'y' => $otherY + intdiv($index, 4) * 135, 'width' => 260, 'height' => 135];
        }
        $yardY = $otherY + max(1, (int) ceil($otherIndoor->count() / 4)) * 135 + 64;
        foreach ($outdoors as $index => $zone) {
            $positions[$zone->id] = ['x' => 40 + ($index % 2) * 520, 'y' => $yardY + intdiv($index, 2) * 150, 'width' => 520, 'height' => 150];
        }

        $result = [];
        foreach ($zones as $zone) {
            $result[] = [...$matrix[$zone->id], ...$positions[$zone->id]];
        }

        return $result;
    }

    /**
     * @param  Collection<int, Zone>  $zones
     * @param  array<int, array<string, mixed>>  $mapZones
     * @return array{hall_y:int,building_bottom:int,height:int,outdoor_y:int,has_outdoors:bool}
     */
    private function mapLayout(Collection $zones, array $mapZones): array
    {
        $classroomRows = max(1, (int) ceil($zones->where('type', ZoneType::Classroom)->count() / 4));
        $hallY = 42 + $classroomRows * 145;
        $indoor = $zones->reject(fn (Zone $zone): bool => in_array($zone->type, [ZoneType::Classroom, ZoneType::Corridor, ZoneType::Playground], true));
        $outdoorY = $hallY + 82 + max(1, (int) ceil($indoor->count() / 4)) * 135 + 64;
        $buildingBottom = $outdoorY - 60;
        $bottom = collect($mapZones)->max(fn (array $zone): int => $zone['y'] + $zone['height']) ?? 0;

        return [
            'hall_y' => $hallY,
            'building_bottom' => $buildingBottom,
            'outdoor_y' => $outdoorY,
            'height' => max(540, $bottom + 36),
            'has_outdoors' => $zones->contains(fn (Zone $zone): bool => $zone->type === ZoneType::Playground),
        ];
    }

    private function zoneTypeLabel(ZoneType $type): string
    {
        return match ($type) {
            ZoneType::Playground => 'Patio',
            ZoneType::Corridor => 'Pasillo',
            ZoneType::Toilet => 'Baño',
            ZoneType::Canteen => 'Comedor',
            ZoneType::Classroom => 'Aula',
            ZoneType::Entrance => 'Entrada',
            ZoneType::Other => 'Espacio',
        };
    }

    /**
     * Suma de cada zona en todo el periodo, para el plano y el ranking.
     *
     * @param  list<array<string, mixed>>  $mapZones
     * @return list<array<string, mixed>>
     */
    private function withTotals(array $mapZones): array
    {
        foreach ($mapZones as $index => $zone) {
            $mapZones[$index]['totals'] = [
                'zone_alert' => array_sum(array_column($zone['buckets'], 'zone_alert')),
                'incident' => array_sum(array_column($zone['buckets'], 'incident')),
                'total' => array_sum(array_column($zone['buckets'], 'total')),
            ];
        }

        return $mapZones;
    }

    /**
     * @param  list<array<string, mixed>>  $mapZones
     */
    private function cellMax(array $mapZones): int
    {
        $max = 0;

        foreach ($mapZones as $zone) {
            $max = max($max, ...array_column($zone['buckets'], 'total'));
        }

        return $max;
    }

    /**
     * @param  list<array<string, mixed>>  $mapZones
     * @return list<array{label: string, value: int, text: string}>
     */
    private function zoneRanking(array $mapZones): array
    {
        $ranking = array_values(array_filter($mapZones, fn (array $zone): bool => $zone['totals']['total'] > 0));
        usort($ranking, fn (array $a, array $b): int => $b['totals']['total'] <=> $a['totals']['total']);

        return array_map($this->rankingRow(...), $ranking);
    }

    /**
     * @param  array<string, mixed>  $zone
     * @return array{label: string, value: int, text: string}
     */
    private function rankingRow(array $zone): array
    {
        $totals = $zone['totals'];

        return [
            'label' => $zone['name'],
            'value' => $totals['total'],
            'text' => "{$totals['total']} · {$totals['zone_alert']} pulsadores y {$totals['incident']} incidencias",
        ];
    }

    /**
     * Cuatro niveles de color relativos al máximo del periodo. El 0 tiene su propio color: es un
     * recuento conocido, no un hueco.
     */
    public static function heatLevel(int $count, int $max): int
    {
        if ($count === 0 || $max === 0) {
            return 0;
        }

        return max(1, (int) ceil($count / $max * 4));
    }

    /**
     * @return list<array{level: int, label: string}>
     */
    private function heatLegend(int $max): array
    {
        $legend = [['level' => 0, 'label' => '0']];
        $previous = 0;

        foreach (range(1, 4) as $level) {
            $upper = (int) floor($max * $level / 4);

            if ($upper <= $previous) {
                continue;
            }

            $lower = $previous + 1;
            $legend[] = ['level' => $level, 'label' => $lower === $upper ? (string) $upper : "{$lower}–{$upper}"];
            $previous = $upper;
        }

        return $legend;
    }
}
