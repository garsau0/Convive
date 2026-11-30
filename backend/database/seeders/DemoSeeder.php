<?php

namespace Database\Seeders;

use App\Enums\Emotion;
use App\Enums\HelpLevel;
use App\Enums\HelpSource;
use App\Enums\HelpStatus;
use App\Enums\IncidentStudentRole;
use App\Enums\Moment;
use App\Enums\ScheduleKind;
use App\Enums\UserRole;
use App\Enums\WitnessReportStatus;
use App\Enums\ZoneAlertSource;
use App\Enums\ZoneAlertStatus;
use App\Enums\ZoneType;
use App\Models\Device\UseCases\DeviceUseCases;
use App\Models\HelpRequest\HelpRequest;
use App\Models\Incident\Incident;
use App\Models\PairingCode\UseCases\PairingCodeUseCases;
use App\Models\Student\Student;
use App\Models\User\User;
use App\Models\WitnessReport\WitnessReport;
use App\Models\Zone\UseCases\ZoneUseCases;
use App\Models\Zone\Zone;
use App\Models\ZoneAlert\ZoneAlert;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Datos sintéticos, estables por fecha y sin información de diagnóstico.
 */
class DemoSeeder extends Seeder
{
    private const SCHOOL_DAYS = DemoFixtures::SCHOOL_DAYS;

    private const PROFILES = [
        ['Lucas', '1º B', 'lucas', 'recurrent_after_break'],
        ['Sara', '1º B', 'sara', 'baseline_change'],
        ['Hugo', '1º B', 'hugo', 'missing_checkins'],
        ['Lucía', '1º B', 'lucia', 'stable'],
        ['Marc', '1º B', 'marc', 'recurrent_help'],
        ['Aitana', '1º B', 'aitana', 'recurring_discomfort'],
        ['Pau', '1º B', 'pau', 'isolated_help'],
        ['Noa', '1º B', 'noa', 'occasional_discomfort'],
        ['Júlia', '1º B', 'julia', 'recurrent_help'],
        ['Iker', '2º A', 'iker', 'academic_decline'],
        ['Carla', '2º A', 'carla', 'recent_pairing'],
        ['Elena', '2º A', 'elena', 'teacher_incidents'],
        ['Adrián', '2º A', 'adrian', 'single_incident'],
        ['Nora', '2º A', 'nora', 'academic_decline_no_wellbeing'],
        ['Leo', '2º A', 'leo', 'stable_no_incidents'],
        ['Vega', '2º A', 'vega', 'recent_enrollment'],
        ['Dani', '2º A', 'dani', 'partial_academic'],
    ];

    /** @var array<string, Zone> */
    private array $zones = [];

    /** @var array<string, User> */
    private array $adults = [];

    /** @var array<string, Student> */
    private array $students = [];

    /** @var list<CarbonImmutable> */
    private array $schoolDays = [];

    public function run(): void
    {
        $this->schoolDays = DemoFixtures::schoolDays();
        $this->createZones();
        $this->createAdults();
        $this->createStudents();
        $this->createSchedules();
        $this->createDevicesAndPairingCodes();
        $this->createCheckIns();
        $this->createHelpRequests();
        $this->createIncidents();
        $this->createWitnessReports();
        $this->createLmsActivity();
        $this->createZoneAlerts();

        $this->command?->info('Dataset demo actualizado sin borrar registros ajenos.');
        $this->command?->info('Referencia temporal: '.$this->schoolDays[array_key_last($this->schoolDays)]->toDateString());
    }

    private function createZones(): void
    {
        $zones = [
            ['patio-pista', 'Patio: pista', ZoneType::Playground, 'Conserjería está al lado de la puerta azul.', 6204],
            ['patio-pista-trasera', 'Patio: pista trasera', ZoneType::Playground, 'La persona adulta de guardia está junto a la fuente.', 6204],
            ['pasillo-1', 'Pasillo de 1º', ZoneType::Corridor, 'Jefatura está al final del pasillo.', null],
            ['banos-planta-baja', 'Baños de la planta baja', ZoneType::Toilet, 'Conserjería está enfrente.', null],
            ['comedor', 'Comedor', ZoneType::Canteen, 'Hay una persona adulta en la puerta.', null],
            ['aula-1b', 'Aula de 1º B', ZoneType::Classroom, null, null],
            ['aula-2a', 'Aula de 2º A', ZoneType::Classroom, null, null],
            ['entrada', 'Entrada', ZoneType::Entrance, 'Conserjería está a la derecha.', null],
        ];

        foreach ($zones as [$code, $name, $type, $nearestHelp, $pictogram]) {
            $this->zones[$code] = Zone::query()->updateOrCreate(['code' => $code], [
                'name' => $name,
                'type' => $type,
                'nearest_help' => $nearestHelp,
                'pictogram_url' => $this->pictogram($pictogram),
            ]);
            app(ZoneUseCases::class)->setAlertKey($this->zones[$code], config('demo.zone_key'));
        }
    }

    private function createAdults(): void
    {
        $password = config('demo.user_password') ?: Str::password(16, symbols: false);
        $adults = [
            'ana' => ['Ana', 'ana.llorens', UserRole::Teacher, 'Tu tutora', 2456],
            'pedro' => ['Pedro', 'pedro.climent', UserRole::Teacher, 'Tu profe de PT', 6556],
            'javier' => ['Javier', 'javier.molina', UserRole::Teacher, 'Tu profe de Mates', null],
            'marta' => ['Marta', 'marta.gisbert', UserRole::Coordinator, 'Orientadora', null],
        ];
        $createdAdult = false;

        foreach ($adults as $key => [$name, $username, $role, $label, $pictogram]) {
            $this->adults[$key] = User::query()->firstOrCreate(
                ['email' => "{$username}@example.test"],
                [
                    'name' => $name,
                    'email_verified_at' => now(),
                    'password' => $password,
                    'role' => $role,
                    'role_label' => $label,
                    'pictogram_url' => $this->pictogram($pictogram),
                ],
            );
            $createdAdult = $createdAdult || $this->adults[$key]->wasRecentlyCreated;
        }

        if ($createdAdult) {
            $this->command?->info("Cuenta docente de demo: ana.llorens@example.test. Contraseña nueva: {$password}");
        }
    }

    private function createStudents(): void
    {
        foreach (self::PROFILES as [$name, $group, $key, $profile]) {
            $student = Student::query()->firstOrCreate(
                ['display_name' => $name],
                ['group' => $group, 'tutor_id' => $this->adults['ana']->id, 'accessibility_profile' => $this->accessibilityProfile()],
            );
            if ($student->group !== $group || $student->tutor_id === null) {
                $student->forceFill(['group' => $group, 'tutor_id' => $this->adults['ana']->id])->save();
            }

            $this->students[$key] = $student;
            $trustedAdults = $key === 'lucas'
                ? [$this->adults['ana']->id => ['position' => 1], $this->adults['pedro']->id => ['position' => 2]]
                : [$this->adults['ana']->id => ['position' => 1], $this->adults['javier']->id => ['position' => 2]];
            $student->trustedAdults()->syncWithoutDetaching($trustedAdults);
        }
    }

    private function createSchedules(): void
    {
        foreach ($this->students as $key => $student) {
            $breakZone = $key === 'lucas' || $key === 'sara' ? 'patio-pista-trasera' : 'patio-pista';
            $classroom = $student->group === '2º A' ? 'aula-2a' : 'aula-1b';
            $slots = [
                ['08:00', '08:15', ScheduleKind::Entry, 'Entrada', 'entrada'],
                ['08:15', '11:00', ScheduleKind::Lesson, 'Clases', $classroom],
                ['11:00', '11:30', ScheduleKind::Recess, 'Recreo', $breakZone],
                ['11:30', '14:30', ScheduleKind::Lesson, 'Clases', $classroom],
                ['14:30', '14:45', ScheduleKind::Departure, 'Salida', 'entrada'],
            ];
            foreach (range(1, 5) as $weekday) {
                foreach ($slots as [$startsAt, $endsAt, $kind, $title, $zone]) {
                    $student->scheduleSlots()->updateOrCreate([
                        'weekday' => $weekday, 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'kind' => $kind,
                    ], ['title' => $title, 'zone_id' => $this->zones[$zone]->id]);
                }
            }
        }
    }

    private function createDevicesAndPairingCodes(): void
    {
        $deviceUseCases = app(DeviceUseCases::class);
        foreach (array_keys($this->students) as $key) {
            $student = $this->students[$key];
            if (! $student->devices()->exists()) {
                $deviceUseCases->register($student, 'Pulsera de '.$student->display_name);
                $linkedDay = in_array($key, ['carla', 'vega'], true) ? DemoFixtures::day(4) : $this->schoolDays[0];
                $student->devices()->latest()->first()?->forceFill([
                    'created_at' => $this->at($linkedDay, '08:00'),
                ])->save();
            }

            if ($key === 'lucas' || $key === 'carla') {
                $code = $key === 'lucas' ? config('demo.pairing_code') : '482914';
                $codes = $student->pairingCodes()->whereNull('used_at')->where('expires_at', '>', now());
                if (! $codes->exists()) {
                    app(PairingCodeUseCases::class)->issue($student, reusable: true, fixedCode: $code);
                }
            }
        }
    }

    private function createCheckIns(): void
    {
        foreach ($this->schoolDays as $dayIndex => $day) {
            foreach (array_keys($this->students) as $studentIndex => $key) {
                if ($this->skipCheckInDay($key, $dayIndex)) {
                    continue;
                }

                if (! in_array(self::SCHOOL_DAYS - 1 - $dayIndex, DemoFixtures::lateDays($key), true)) {
                    $this->createCheckIn($key, $day, Moment::Arrival, $this->arrivalEmotion($key, $dayIndex, $studentIndex), 'entrada');
                }
                $emotion = $this->afterBreakEmotion($key, $dayIndex, $studentIndex);
                $zone = in_array($key, ['lucas', 'sara'], true) ? 'patio-pista-trasera' : 'patio-pista';
                $this->createCheckIn($key, $day, Moment::AfterBreak, $emotion, $zone);
            }
        }
    }

    private function skipCheckInDay(string $key, int $dayIndex): bool
    {
        return DemoFixtures::isAbsent($key, self::SCHOOL_DAYS - 1 - $dayIndex)
            || ($key === 'hugo' && $dayIndex >= self::SCHOOL_DAYS - 8)
            || (in_array($key, ['carla', 'vega'], true) && $dayIndex < self::SCHOOL_DAYS - 5)
            || ($key === 'nora' && $dayIndex < self::SCHOOL_DAYS - 2)
            || ($key === 'dani' && $dayIndex < self::SCHOOL_DAYS - 3);
    }

    private function arrivalEmotion(string $key, int $dayIndex, int $studentIndex): Emotion
    {
        if ($key === 'aitana' && $dayIndex % 3 !== 0) {
            return Emotion::Okay;
        }

        if ($key === 'sara' && $dayIndex >= self::SCHOOL_DAYS - 10) {
            return Emotion::Bad;
        }

        if ($key === 'lucas' && $dayIndex < self::SCHOOL_DAYS - 10) {
            return Emotion::Good;
        }

        return [Emotion::Good, Emotion::Okay, Emotion::Good, Emotion::Good, Emotion::Okay][($dayIndex + $studentIndex) % 5];
    }

    private function afterBreakEmotion(string $key, int $dayIndex, int $studentIndex): Emotion
    {
        if ($key === 'lucas') {
            return $dayIndex < self::SCHOOL_DAYS - 10
                ? ($dayIndex % 5 === 0 ? Emotion::Okay : Emotion::Good)
                : Emotion::Bad;
        }
        if ($key === 'sara') {
            return Emotion::Good;
        }
        if ($key === 'aitana' && $dayIndex % 2 === 0) {
            return Emotion::Bad;
        }
        if ($key === 'noa' && $dayIndex % 6 === 0) {
            return Emotion::Bad;
        }
        if ($key === 'lucia' && $dayIndex >= 10 && $dayIndex < 20 && $dayIndex % 4 === 0) {
            return Emotion::Bad;
        }

        return [Emotion::Good, Emotion::Good, Emotion::Okay, Emotion::Good, Emotion::Good][($dayIndex + $studentIndex) % 5];
    }

    private function createCheckIn(string $key, CarbonImmutable $day, Moment $moment, Emotion $emotion, string $zone): void
    {
        $student = $this->students[$key];
        $time = $moment === Moment::Arrival ? '08:10' : '11:35';
        $createdAt = $this->at($day, $time);
        $exists = $student->checkIns()
            ->where('moment', $moment->value)
            ->whereBetween('created_at', [$day->startOfDay()->utc(), $day->endOfDay()->utc()])
            ->exists();

        if (! $exists) {
            DB::table('check_ins')->insert([
                'student_id' => $student->id, 'emotion' => $emotion->value, 'moment' => $moment->value,
                'zone_id' => $this->zones[$zone]->id, 'created_at' => $createdAt, 'updated_at' => $createdAt,
            ]);
        }
    }

    private function createHelpRequests(): void
    {
        $events = [
            ['lucas', 0, HelpStatus::OnTheWay],
            ['lucas', 1, HelpStatus::Resolved],
            ['lucas', 2, HelpStatus::Resolved],
            ['marc', 0, HelpStatus::Sent],
            ['marc', 1, HelpStatus::Resolved],
            ['sara', 0, HelpStatus::Seen],
            ['pau', 0, HelpStatus::Sent],
            ['julia', 0, HelpStatus::Resolved],
            ['julia', 1, HelpStatus::Resolved],
            ['carla', 0, HelpStatus::Seen],
        ];
        foreach (['lucas', 'marc'] as $key) {
            for ($daysAgo = 10; $daysAgo < 22; $daysAgo++) {
                $events[] = [$key, $daysAgo, HelpStatus::Resolved];
            }
        }
        foreach (['sara', 'hugo', 'lucia', 'aitana', 'pau', 'noa', 'julia', 'iker', 'elena', 'adrian', 'nora', 'leo', 'dani'] as $key) {
            $events[] = [$key, 17, HelpStatus::Resolved];
        }
        $events[] = ['marc', 23, HelpStatus::Cancelled];
        foreach ($events as $index => [$key, $daysAgo, $status]) {
            if ($key === 'pau' && $daysAgo === 17) {
                continue;
            }
            $this->createHelpRequest($key, $daysAgo, $index, $status);
        }
    }

    private function createHelpRequest(string $key, int $schoolDaysAgo, int $index, HelpStatus $status): void
    {
        if ($status->isOpen() && $this->students[$key]->helpRequests()->whereIn('status', HelpStatus::open())->exists()) {
            return;
        }

        $day = $this->schoolDays[max(0, self::SCHOOL_DAYS - 1 - $schoolDaysAgo)];
        $createdAt = $this->at($day, '11:'.str_pad((string) (5 + ($index % 20)), 2, '0', STR_PAD_LEFT));
        if (HelpRequest::query()->where('student_id', $this->students[$key]->id)->where('created_at', $createdAt)->exists()) {
            return;
        }

        $seenAt = in_array($status, [HelpStatus::Seen, HelpStatus::OnTheWay, HelpStatus::Resolved], true)
            ? $createdAt->addSeconds(20) : null;
        $onTheWayAt = in_array($status, [HelpStatus::OnTheWay, HelpStatus::Resolved], true)
            ? $createdAt->addSeconds(35) : null;
        $resolvedAt = $status === HelpStatus::Resolved ? $createdAt->addMinutes(8) : null;
        $cancelledAt = $status === HelpStatus::Cancelled ? $createdAt->addMinutes(2) : null;
        $zoneKey = $key === 'lucas' ? 'patio-pista-trasera' : 'patio-pista';
        $request = new HelpRequest;
        $request->forceFill([
            'student_id' => $this->students[$key]->id,
            'level' => HelpLevel::Urgent,
            'status' => $status,
            'source' => HelpSource::Button,
            'zone_id' => $this->zones[$zoneKey]->id,
            'target_user_id' => $this->adults['ana']->id,
            'responder_user_id' => in_array($status, [HelpStatus::OnTheWay, HelpStatus::Resolved], true)
                ? $this->adults[$index % 2 === 0 ? 'ana' : 'javier']->id
                : null,
            'seen_at' => $seenAt,
            'on_the_way_at' => $onTheWayAt,
            'resolved_at' => $resolvedAt,
            'cancelled_at' => $cancelledAt,
            'resolution_note' => $status === HelpStatus::Resolved ? 'Se comprobó cómo estaba y se acordó un apoyo.' : null,
            'created_at' => $createdAt,
            'updated_at' => $resolvedAt ?? $cancelledAt ?? $onTheWayAt ?? $seenAt ?? $createdAt,
        ])->save();
    }

    private function createIncidents(): void
    {
        $stories = [
            ['exclusion', 'patio-pista-trasera', '11:10', 'Lucas pidió participar en el juego de la pista trasera. Elena estaba cerca. El grupo continuó sin responder y Ana se acercó.'],
            ['teasing', 'patio-pista-trasera', '11:15', 'Durante el recreo se escucharon risas cuando Lucas intentó entrar en el juego. Pedro se acercó y ofreció acompañamiento.'],
            ['conflict', 'pasillo-1', '12:00', 'En el cambio de clase Elena pidió espacio para pasar. Javier ayudó a organizar el paso sin atribuir intenciones.'],
            ['other', 'comedor', '13:15', 'Elena quedó apartada de la mesa durante una actividad. Una docente preguntó qué necesitaba y acompañó al grupo.'],
            ['conflict', 'pasillo-1', '10:00', 'Adrián y otra persona discutieron por el turno para recoger material. Ana ayudó a repartir los turnos.'],
            ['exclusion', 'patio-pista-trasera', '11:05', 'Una persona pidió entrar en un juego de pelota y no recibió respuesta. La guardia propuso explicar las reglas de participación.'],
            ['teasing', 'patio-pista-trasera', '11:12', 'Se escucharon imitaciones de la forma de hablar de una persona. Un docente las interrumpió y habló con el grupo.'],
            ['conflict', 'pasillo-1', '09:00', 'Dos personas querían usar el mismo estuche. Con apoyo de Javier acordaron esperar su turno.'],
            ['other', 'banos-planta-baja', '10:00', 'Una persona esperaba junto al baño sin querer entrar. La docente de guardia comprobó que tuviera acompañamiento.'],
            ['exclusion', 'patio-pista-trasera', '11:20', 'Un grupo cambió las reglas de un juego cuando alguien quiso incorporarse. La guardia pidió aclararlas para todas las personas.'],
            ['teasing', 'patio-pista-trasera', '11:08', 'En la pista se oyeron comentarios sobre una mochila. Pedro recordó al grupo que evitara comentarios personales.'],
            ['conflict', 'pasillo-1', '12:00', 'Durante el cambio de clase varias mochilas bloquearon el paso. Ana acompañó al grupo para despejarlo.'],
            ['other', 'comedor', '14:00', 'Una persona se quedó sin sitio en una mesa. El personal de comedor ayudó a encontrar un lugar.'],
            ['conflict', 'patio-pista', '11:18', 'Hubo un desacuerdo sobre la puntuación de un partido. La guardia escuchó las dos versiones y paró el juego.'],
            ['teasing', 'patio-pista-trasera', '11:14', 'Se escucharon comentarios sobre una equivocación durante el juego. La docente recordó que todas las personas pueden equivocarse.'],
            ['exclusion', 'patio-pista-trasera', '11:11', 'Una persona permaneció junto a la fuente mientras se organizaban equipos. Pedro preguntó si quería jugar y facilitó una invitación.'],
            ['conflict', 'pasillo-1', '13:00', 'Al salir del aula se produjo un empujón entre varias personas. La docente separó el grupo y escuchó lo ocurrido.'],
            ['other', 'banos-planta-baja', '12:00', 'Una persona avisó de voces altas junto al baño. Javier se acercó y recordó mantener libre la entrada.'],
            ['conflict', 'aula-1b', '09:30', 'Dos personas reclamaron el mismo cuaderno. Ana revisó el material con ellas y encontró una alternativa.'],
            ['teasing', 'patio-pista-trasera', '11:16', 'Se oyeron risas después de que una persona fallara un lanzamiento. La guardia detuvo el juego y habló sobre el respeto.'],
            ['exclusion', 'patio-pista-trasera', '11:21', 'Al repartir los equipos una persona no fue incluida. El docente propuso reorganizar la actividad entre todo el grupo.'],
            ['other', 'pasillo-1', '10:00', 'Una persona esperaba sola en el pasillo después de clase. Una docente preguntó si deseaba compañía.'],
            ['conflict', 'comedor', '14:10', 'Dos personas discutieron por un asiento. El personal les ayudó a encontrar dos lugares disponibles.'],
            ['teasing', 'patio-pista-trasera', '11:09', 'Durante un juego se repitió un apodo que una persona pidió dejar de oír. La guardia recordó respetar esa petición.'],
            ['conflict', 'pasillo-1', '12:00', 'Una fila se desordenó en el cambio de clase. Javier pidió dejar espacio y acompañó la entrada al aula.'],
            ['other', 'entrada', '08:15', 'Una persona dejó caer sus materiales en la entrada. Conserjería pidió ayuda para recogerlos sin aglomeraciones.'],
            ['exclusion', 'patio-pista-trasera', '11:17', 'Un grupo empezó un juego sin avisar a quien esperaba cerca. Ana facilitó que se explicara cómo participar.'],
            ['teasing', 'patio-pista-trasera', '11:13', 'Se escucharon comentarios sobre la ropa de una persona. Pedro detuvo los comentarios y ofreció conversar por separado.'],
            ['conflict', 'aula-2a', '10:30', 'Dos personas utilizaron a la vez el mismo material. La docente propuso compartirlo por turnos.'],
            ['other', 'banos-planta-baja', '09:00', 'Una persona pidió apoyo para cruzar el pasillo hacia los baños. Javier la acompañó hasta la puerta.'],
            ['conflict', 'pasillo-1', '11:30', 'Al volver del patio hubo una discusión por el orden de entrada. Ana ayudó a formar una fila sin empujones.'],
            ['exclusion', 'patio-pista-trasera', '11:19', 'Una persona expresó que no encontraba con quién jugar. La guardia preguntó al grupo por actividades abiertas.'],
            ['teasing', 'patio-pista-trasera', '11:06', 'Varias personas se rieron tras una caída sin lesiones. Pedro comprobó cómo estaba la persona y pidió respeto.'],
            ['conflict', 'comedor', '13:45', 'Hubo un desacuerdo sobre quién había reservado una silla. El personal acompañó una solución entre las partes.'],
            ['other', 'pasillo-1', '13:00', 'Una persona se retiró de una conversación al cambiar de clase. La docente ofreció escucharla en un lugar tranquilo.'],
            ['exclusion', 'patio-pista-trasera', '11:22', 'Una persona esperó fuera del corro durante un juego. La guardia invitó al grupo a revisar cómo incorporarse.'],
            ['teasing', 'patio-pista-trasera', '11:23', 'Se escucharon comentarios desagradables sobre un dibujo. Una docente intervino y recordó cuidar las palabras.'],
            ['conflict', 'pasillo-1', '10:00', 'Dos personas discutieron por una carpeta confundida con otra. Javier ayudó a identificar a quién pertenecía.'],
        ];
        foreach ($stories as $index => [$type, $zoneKey, $time, $note]) {
            $dayAgo = $index < 5 ? [0, 2, 1, 3, 4][$index] : ($index - 5) % 21;
            $day = $this->schoolDays[self::SCHOOL_DAYS - 1 - $dayAgo];
            $occurredAt = $this->at($day, $time);
            if (Incident::query()->where('note', $note)->exists()) {
                continue;
            }
            $incident = new Incident;
            $incident->forceFill([
                'reporter_user_id' => $this->adults[['pedro', 'javier', 'ana'][$index % 3]]->id,
                'zone_id' => $this->zones[$zoneKey]->id,
                'type' => $type,
                'note' => $note,
                'occurred_at' => $occurredAt,
                'created_at' => $occurredAt,
                'updated_at' => $occurredAt,
            ])->save();
            if ($index < 5) {
                $studentKey = match ($index) {
                    0, 1 => 'lucas',
                    2, 3 => 'elena',
                    default => 'adrian',
                };
                $incident->students()->syncWithoutDetaching([$this->students[$studentKey]->id => ['role' => IncidentStudentRole::Affected->value]]);
                if ($index === 0) {
                    $incident->students()->syncWithoutDetaching([$this->students['elena']->id => ['role' => IncidentStudentRole::Involved->value]]);
                }
            }
        }
    }

    private function createWitnessReports(): void
    {
        $descriptions = [
            'Durante el recreo vi que a Lucas no le dejaban jugar en la pista trasera. Varias personas se rieron y se quedó junto a la fuente.',
            'Esta mañana en el pasillo escuché comentarios desagradables durante el cambio de clase.',
            'Una persona se quedó sola junto a la pista mientras el grupo comenzaba a jugar.',
            'Vi que Lucaz se apartaba del juego en la pista trasera y una persona adulta se acercó.',
            'Parecía que alguien no quería participar, pero no escuché lo que pasó.',
            'En el pasillo, Elena pidió pasar y la mochila de Adrián ocupaba parte del paso. Una docente les ayudó a dejar espacio.',
            'Lucas intentó acercarse al juego en la pista trasera y no recibió respuesta.',
            'Escuché gritos cerca del comedor.',
            'Una conversación terminó con una persona apartada.',
            'Escuché comentarios desagradables en el patio.',
            'Vi una discusión breve en la entrada.',
            'Una persona adulta se acercó para ayudar.',
            'En el aula hubo un desacuerdo por un lápiz y se pidió ayuda.',
            'Un grupo dejó espacio después de hablar con una docente.',
            'No pude ver qué había sucedido detrás de la puerta.',
            'El ruido parecía venir de otra clase.',
            'Se escucharon burlas durante el recreo junto a la pista.',
            'Dos personas discutieron por material en el pasillo.',
            'Durante la comida una persona se sentó sola.',
            'En un cambio de clase se bloqueó el paso en el pasillo.',
        ];
        foreach ($descriptions as $index => $description) {
            $day = $this->schoolDays[self::SCHOOL_DAYS - 1 - $index];
            $createdAt = $this->at($day, $index === 18 ? '14:30' : '12:'.str_pad((string) (10 + $index), 2, '0', STR_PAD_LEFT));
            if (WitnessReport::query()->where('description', $description)->exists()) {
                continue;
            }
            $status = $index < 8 ? WitnessReportStatus::New : ($index < 13 || $index >= 16 ? WitnessReportStatus::Reviewed : WitnessReportStatus::Dismissed);
            $reportZones = [
                'patio-pista-trasera', 'pasillo-1', 'patio-pista', 'patio-pista-trasera',
                'patio-pista', 'pasillo-1', 'patio-pista-trasera', 'comedor',
                'aula-1b', 'patio-pista', 'entrada', 'pasillo-1', 'aula-1b',
                'patio-pista', 'pasillo-1', 'aula-2a', 'patio-pista-trasera',
                'pasillo-1', 'comedor', 'pasillo-1',
            ];
            $zoneKey = $reportZones[$index];
            $what = [
                'exclusion', 'insults', 'exclusion', 'exclusion', 'other', 'conflict', 'exclusion', 'other',
                'exclusion', 'insults', 'conflict', 'other', 'conflict', 'other', 'other', 'other',
                'insults', 'conflict', 'other', 'conflict',
            ][$index];
            $when = [
                'En el recreo', 'Esta mañana', 'En el recreo', 'En el recreo', null, 'Al cambiar de clase', 'En el recreo', null,
                null, 'En el recreo', null, null, 'En clase', null, null, null,
                'En el recreo', 'Al cambiar de clase', 'En la comida', 'Al cambiar de clase',
            ][$index];
            $incident = null;
            if ($index >= 16) {
                $incident = Incident::query()->firstOrNew(['note' => $description]);
                if (! $incident->exists) {
                    $incident->forceFill([
                        'reporter_user_id' => $this->adults['marta']->id,
                        'zone_id' => $this->zones[$zoneKey]->id,
                        'type' => ['teasing', 'conflict', 'other', 'conflict'][$index - 16],
                        'occurred_at' => $this->at($day, $index === 18 ? '14:00' : '11:00'),
                        'created_at' => $createdAt->addMinutes(5),
                        'updated_at' => $createdAt->addMinutes(5),
                    ])->save();
                }
            }
            $report = new WitnessReport;
            $report->forceFill([
                'zone_id' => $this->zones[$zoneKey]->id,
                'what' => $what,
                'when_label' => $when,
                'description' => $description,
                'status' => $status,
                'reviewed_by' => $status === WitnessReportStatus::New ? null : $this->adults['marta']->id,
                'converted_incident_id' => $incident?->id,
                'created_at' => $createdAt,
                'updated_at' => $incident ? $createdAt->addMinutes(5) : $createdAt,
            ])->save();
        }
    }

    private function createLmsActivity(): void
    {
        $rows = [];
        foreach ($this->schoolDays as $dayIndex => $day) {
            foreach (array_keys($this->students) as $studentIndex => $key) {
                if ($key === 'vega' && $dayIndex < self::SCHOOL_DAYS - 5) {
                    continue;
                }
                if ($key === 'dani' && $dayIndex < self::SCHOOL_DAYS - 2) {
                    continue;
                }
                $rows[] = $this->lmsRow($key, $day, $dayIndex, $studentIndex);
            }
        }
        $today = DemoFixtures::today();
        for ($daysAgo = 1; $daysAgo <= 6; $daysAgo++) {
            $day = $today->subDays($daysAgo);
            if ($day->isWeekday()) {
                continue;
            }
            $previousIndex = 0;
            foreach ($this->schoolDays as $index => $schoolDay) {
                if ($schoolDay->lt($day)) {
                    $previousIndex = $index;
                }
            }
            $rows[] = $this->lmsRow('iker', $day, $previousIndex, 8);
        }
        DB::table('lms_activity')->insertOrIgnore($rows);
    }

    private function createZoneAlerts(): void
    {
        $zones = [
            'patio-pista-trasera', 'patio-pista-trasera', 'patio-pista-trasera',
            'pasillo-1', 'pasillo-1', 'banos-planta-baja', 'comedor', 'patio-pista',
        ];
        for ($index = 0; $index < 32; $index++) {
            $day = $this->schoolDays[self::SCHOOL_DAYS - 1 - ($index % 20)];
            $zone = $this->zones[$zones[$index % count($zones)]];
            $triggeredAt = $this->at($day, $zone->code === 'pasillo-1' ? '12:00' : '11:10');
            if (ZoneAlert::query()->where('zone_id', $zone->id)->where('triggered_at', $triggeredAt)->exists()) {
                continue;
            }
            $status = $index === 0 ? ZoneAlertStatus::Pending : ($index === 1 ? ZoneAlertStatus::OnTheWay : ZoneAlertStatus::Resolved);
            $presses = $index % 3 === 0 ? 3 : 1;
            $lastPressed = $triggeredAt->addSeconds(($presses - 1) * 40);
            $alert = new ZoneAlert;
            $alert->forceFill([
                'zone_id' => $zone->id,
                'source' => $index % 2 === 0 ? ZoneAlertSource::Button : ZoneAlertSource::Panel,
                'status' => $status,
                'triggered_at' => $triggeredAt,
                'presses' => $presses,
                'last_pressed_at' => $lastPressed,
                'claimed_by' => $status === ZoneAlertStatus::Pending ? null : $this->adults['ana']->id,
                'claimed_at' => $status === ZoneAlertStatus::Pending ? null : $lastPressed->addMinute(),
                'resolved_at' => $status === ZoneAlertStatus::Resolved ? $lastPressed->addMinutes(8) : null,
                'resolution_note' => $status === ZoneAlertStatus::Resolved ? 'Una persona adulta acudió a la zona.' : null,
                'created_at' => $triggeredAt,
                'updated_at' => match ($status) {
                    ZoneAlertStatus::Pending => $lastPressed,
                    ZoneAlertStatus::OnTheWay => $lastPressed->addMinute(),
                    ZoneAlertStatus::Resolved => $lastPressed->addMinutes(8),
                },
            ])->save();
        }
    }

    private function lmsRow(string $key, CarbonImmutable $day, int $dayIndex, int $studentIndex): array
    {
        $recentStart = DemoFixtures::today()->subDays(13);
        $declining = in_array($key, ['lucas', 'iker', 'nora'], true) && $day->gte($recentStart);
        $due = intdiv($dayIndex, 2);
        $baseIndex = 0;
        foreach ($this->schoolDays as $candidateIndex => $candidate) {
            if ($candidate->lt($recentStart)) {
                $baseIndex = $candidateIndex;
            }
        }
        $submitted = $declining ? intdiv($baseIndex, 2) + intdiv($dayIndex - $baseIndex, 4) : $due;
        $lastAccessDay = $day;
        if ($key === 'iker' && $day->gte(DemoFixtures::today()->subDays(6))) {
            $lastAccessDay = null;
        }
        if ($key === 'dani') {
            $lastAccessDay = $dayIndex % 2 === 0 ? $day : null;
        }
        $syncedAt = $this->at($day, '22:00');

        return [
            'student_id' => $this->students[$key]->id,
            'day' => $day->toDateString(),
            'last_access_at' => $lastAccessDay ? $this->at($lastAccessDay, '17:'.str_pad((string) (20 + $studentIndex), 2, '0', STR_PAD_LEFT)) : null,
            'assignments_due' => $key === 'vega' ? intdiv($dayIndex - (self::SCHOOL_DAYS - 5), 2) : $due,
            'assignments_submitted' => $key === 'vega' ? intdiv($dayIndex - (self::SCHOOL_DAYS - 5), 2) : $submitted,
            'grade_percent' => $key === 'dani' ? null : ($declining ? ($day->lt($recentStart->addDays(5)) ? 65.0 : 55.0) : ($key === 'lucia' && $dayIndex < 25 ? ($dayIndex < 15 ? 65.0 : 70.0) : 78.0)),
            'synced_at' => $syncedAt,
            'created_at' => $syncedAt,
            'updated_at' => $syncedAt,
        ];
    }

    private function accessibilityProfile(): array
    {
        return [
            'communication_mode' => 'pictograms_text',
            'read_aloud' => false,
            'text_scale' => 1.0,
            'high_contrast' => false,
            'reduce_motion' => false,
            'sounds' => false,
            'vibration' => true,
            'ask_who' => false,
        ];
    }

    private function at(CarbonImmutable $day, string $time): CarbonImmutable
    {
        return $day->setTimeFromTimeString($time)->utc();
    }

    private function pictogram(?int $id): ?string
    {
        return $id === null ? null : "https://static.arasaac.org/pictograms/{$id}/{$id}_500.png";
    }
}
