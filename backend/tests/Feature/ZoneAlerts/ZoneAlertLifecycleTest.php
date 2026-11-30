<?php

use App\Enums\UserRole;
use App\Enums\ZoneAlertSource;
use App\Enums\ZoneAlertStatus;
use App\Livewire\ZoneAlerts\Simulator;
use App\Models\User\User;
use App\Models\Zone\Zone;
use App\Models\ZoneAlert\UseCases\ZoneAlertUseCases;
use App\Models\ZoneAlert\ZoneAlert;
use App\Policies\ZoneAlertPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

function createZoneAlertZone(string $name = 'Patio'): Zone
{
    return Zone::query()->create([
        'code' => strtolower(str_replace(' ', '-', $name)).'-'.fake()->unique()->numerify('###'),
        'name' => $name,
        'type' => 'playground',
    ]);
}

function createZoneAlertUser(UserRole $role = UserRole::Teacher): User
{
    return User::factory()->create(['role' => $role]);
}

it('creates zone-only demo alert with server timestamp and deduplicates a repeated pulse', function () {
    $actor = createZoneAlertUser();
    $zone = createZoneAlertZone();
    $useCases = app(ZoneAlertUseCases::class);

    $first = $useCases->pulse($zone, ZoneAlertSource::Panel);
    $second = $useCases->pulse($zone, ZoneAlertSource::Panel);

    expect($first['created'])->toBeTrue()
        ->and($second['created'])->toBeFalse()
        ->and($second['zone_alert']->is($first['zone_alert']))->toBeTrue()
        ->and($first['zone_alert']->status)->toBe(ZoneAlertStatus::Pending)
        ->and($first['zone_alert']->source)->toBe(ZoneAlertSource::Panel)
        ->and($second['zone_alert']->presses)->toBe(2)
        ->and($first['zone_alert']->triggered_at)->not->toBeNull()
        ->and($first['zone_alert']->getAttribute('student_id'))->toBeNull()
        ->and(ZoneAlert::query()->count())->toBe(1);
});

it('allows a new pulse after the bounded deduplication window', function () {
    $actor = createZoneAlertUser();
    $zone = createZoneAlertZone();
    $useCases = app(ZoneAlertUseCases::class);

    $useCases->pulse($zone, ZoneAlertSource::Panel);
    $this->travel(121)->seconds();
    $second = $useCases->pulse($zone, ZoneAlertSource::Panel);

    expect($second['created'])->toBeTrue()
        ->and(ZoneAlert::query()->count())->toBe(2);
});

it('enforces pending to on the way to resolved lifecycle and records the attending actor', function () {
    $actor = createZoneAlertUser();
    $zone = createZoneAlertZone();
    $alert = app(ZoneAlertUseCases::class)->pulse($zone, ZoneAlertSource::Panel)['zone_alert'];
    $useCases = app(ZoneAlertUseCases::class);

    expect($useCases->claim($alert, $actor))->toBeTrue();

    $alert->refresh();
    expect($alert->status)->toBe(ZoneAlertStatus::OnTheWay)
        ->and($alert->claimed_by)->toBe($actor->id)
        ->and($alert->claimed_at)->not->toBeNull()
        ->and($useCases->resolve($alert, $actor, 'Presencia adulta confirmada.'))->toBeTrue();

    $alert->refresh();
    expect($alert->status)->toBe(ZoneAlertStatus::Resolved)
        ->and($alert->resolved_at)->not->toBeNull()
        ->and($alert->resolution_note)->toBe('Presencia adulta confirmada.')
        ->and($useCases->claim($alert, $actor))->toBeFalse();
});

it('prevents a second staff member from claiming an already claimed alert', function () {
    $firstStaff = createZoneAlertUser();
    $secondStaff = createZoneAlertUser();
    $alert = app(ZoneAlertUseCases::class)->pulse(createZoneAlertZone(), ZoneAlertSource::Panel)['zone_alert'];
    $useCases = app(ZoneAlertUseCases::class);

    expect($useCases->claim($alert, $firstStaff))->toBeTrue()
        ->and($useCases->claim($alert, $secondStaff))->toBeFalse()
        ->and($alert->fresh()->claimed_by)->toBe($firstStaff->id);
});

it('applies the demo pulse rate limit to authenticated staff', function () {
    Gate::policy(ZoneAlert::class, ZoneAlertPolicy::class);
    $actor = createZoneAlertUser();
    $zone = createZoneAlertZone();
    for ($attempt = 0; $attempt < 10; $attempt++) {
        RateLimiter::hit('zone-alert-panel:'.$actor->getAuthIdentifier(), 60);
    }

    Livewire::actingAs($actor)->test(Simulator::class)->call('pulse', $zone->id)->assertSet('feedbackType', 'alert');
    expect(ZoneAlert::query()->count())->toBe(0);
});

it('limits access to authenticated staff and restricts resolve to the claimant or coordinator', function () {
    $policy = new ZoneAlertPolicy;
    $teacher = createZoneAlertUser();
    $otherTeacher = createZoneAlertUser();
    $coordinator = createZoneAlertUser(UserRole::Coordinator);
    $alert = new ZoneAlert;
    $alert->forceFill([
        'zone_id' => createZoneAlertZone()->id,
        'status' => ZoneAlertStatus::OnTheWay,
        'triggered_at' => now(),
        'claimed_by' => $teacher->id,
        'claimed_at' => now(),
        'source' => ZoneAlertSource::Panel,
    ]);
    $alert->save();

    expect($policy->viewAny($teacher))->toBeTrue()
        ->and($policy->viewAny($otherTeacher))->toBeTrue()
        ->and($policy->resolve($teacher, $alert))->toBeTrue()
        ->and($policy->resolve($otherTeacher, $alert))->toBeFalse()
        ->and($policy->resolve($coordinator, $alert))->toBeTrue();
});

it('rejects unknown zone ids at server-side lookup', function () {
    Gate::policy(ZoneAlert::class, ZoneAlertPolicy::class);
    $actor = createZoneAlertUser();

    Livewire::actingAs($actor)
        ->test(Simulator::class)
        ->call('pulse', 999999)
        ->assertNotFound();
});

it('does not allow an unauthenticated user to open the demo simulator', function () {
    Gate::policy(ZoneAlert::class, ZoneAlertPolicy::class);

    Livewire::test(Simulator::class)->assertForbidden();
});
