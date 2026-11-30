<?php

namespace App\Models\CheckIn\UseCases;

use App\Enums\Emotion;
use App\Enums\Moment;
use App\Models\CheckIn\CheckIn;
use App\Models\Common\RowLock;
use App\Models\Student\Student;
use App\Models\Zone\UseCases\ZoneUseCases;
use Illuminate\Support\Facades\DB;

/**
 * Anti-saturación (D21), con los mismos límites que la pulsera (CHECKIN_LIMITS en
 * simulator/js/config.js): la misma emoción en menos de 2 minutos, o más de 5 en 10 minutos, no se
 * guarda otra vez. Se devuelve el último check-in y la pulsera dice "Gracias." igual.
 */
class CheckInUseCases
{
    private const SAME_EMOTION_SECONDS = 120;

    private const MAX_PER_WINDOW = 5;

    private const WINDOW_SECONDS = 600;

    public function __construct(private ZoneUseCases $zones) {}

    public function record(Student $student, Emotion $emotion, Moment $moment, ?string $zoneCode): CheckIn
    {
        return DB::transaction(fn (): CheckIn => $this->recordInTransaction($student, $emotion, $moment, $zoneCode));
    }

    private function recordInTransaction(Student $student, Emotion $emotion, Moment $moment, ?string $zoneCode): CheckIn
    {
        // Bloquea al alumno para que dos pulsaciones a la vez no se cuelen las dos
        RowLock::lock($student);

        $repeated = $this->repeatedCheckIn($student, $emotion);

        if ($repeated !== null) {
            return $repeated->load('zone');
        }

        $checkIn = $student->checkIns()->create([
            'emotion' => $emotion,
            'moment' => $moment,
            'zone_id' => $zoneCode === null ? null : $this->zones->findByCode($zoneCode)?->id,
        ]);

        return $checkIn->load('zone');
    }

    private function repeatedCheckIn(Student $student, Emotion $emotion): ?CheckIn
    {
        $latest = $student->checkIns()->latest('id')->first();

        if ($latest === null) {
            return null;
        }

        $sameEmotionTooSoon = $latest->emotion === $emotion
            && $latest->created_at->gt(now()->subSeconds(self::SAME_EMOTION_SECONDS));

        if ($sameEmotionTooSoon || $this->tooManyRecently($student)) {
            return $latest;
        }

        return null;
    }

    private function tooManyRecently(Student $student): bool
    {
        return $student->checkIns()
            ->where('created_at', '>', now()->subSeconds(self::WINDOW_SECONDS))
            ->count() >= self::MAX_PER_WINDOW;
    }
}
