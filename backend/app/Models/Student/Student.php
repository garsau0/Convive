<?php

namespace App\Models\Student;

use App\Models\AiSummary\AiSummary;
use App\Models\CheckIn\CheckIn;
use App\Models\Device\Device;
use App\Models\ExternalId\ExternalId;
use App\Models\HelpRequest\HelpRequest;
use App\Models\Incident\Incident;
use App\Models\LmsActivity\LmsActivity;
use App\Models\PairingCode\PairingCode;
use App\Models\ScheduleSlot\ScheduleSlot;
use App\Models\User\User;
use Database\Factories\Student\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Laravel\Sanctum\HasApiTokens;

// No es un User: no tiene email ni contraseña. Se autentica con el token de su pulsera.
#[Fillable(['display_name', 'group', 'tutor_id', 'accessibility_profile', 'avatar_url'])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasApiTokens, HasFactory;

    protected function casts(): array
    {
        return [
            'accessibility_profile' => 'array',
        ];
    }

    // La misma regla que StudentPolicy::view, para listados: coordinación ve a todos; un profe, a
    // los alumnos de los que es tutor o persona de confianza
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isCoordinator()) {
            return;
        }

        $query->where(fn (Builder $students): Builder => $students
            ->where('tutor_id', $user->id)
            ->orWhereHas('trustedAdults', fn (Builder $adults): Builder => $adults->whereKey($user->id)));
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function trustedAdults(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'trusted_adults')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function pairingCodes(): HasMany
    {
        return $this->hasMany(PairingCode::class);
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }

    public function helpRequests(): HasMany
    {
        return $this->hasMany(HelpRequest::class);
    }

    public function scheduleSlots(): HasMany
    {
        return $this->hasMany(ScheduleSlot::class);
    }

    public function aiSummaries(): HasMany
    {
        return $this->hasMany(AiSummary::class);
    }

    public function lmsActivity(): HasMany
    {
        return $this->hasMany(LmsActivity::class);
    }

    public function incidents(): BelongsToMany
    {
        return $this->belongsToMany(Incident::class)->withPivot('role');
    }

    public function externalIds(): MorphMany
    {
        return $this->morphMany(ExternalId::class, 'entity');
    }
}
