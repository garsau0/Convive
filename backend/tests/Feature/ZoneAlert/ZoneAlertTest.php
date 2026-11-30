<?php

namespace Tests\Feature\ZoneAlert;

use App\Enums\ZoneAlertSource;
use App\Enums\ZoneAlertStatus;
use App\Enums\ZoneType;
use App\Models\Zone\UseCases\ZoneUseCases;
use App\Models\Zone\Zone;
use App\Models\ZoneAlert\ZoneAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ZoneAlertTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'clave-de-prueba';

    protected function setUp(): void
    {
        parent::setUp();

        $zone = Zone::create(['code' => 'patio-pista-trasera', 'name' => 'Patio: pista trasera', 'type' => ZoneType::Playground]);
        app(ZoneUseCases::class)->setAlertKey($zone, self::KEY);
    }

    private function press(?string $key = self::KEY, string $zone = 'patio-pista-trasera'): TestResponse
    {
        $headers = $key === null ? [] : ['X-Zone-Key' => $key];

        return $this->postJson('/api/v1/zone-alerts', ['zone_code' => $zone], $headers);
    }

    public function test_pressing_the_button_creates_an_anonymous_alert_in_the_contract_shape(): void
    {
        $this->press()
            ->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'zone' => ['code', 'name', 'type'], 'presses', 'created_at', 'last_pressed_at']])
            ->assertJsonPath('data.zone.code', 'patio-pista-trasera')
            ->assertJsonPath('data.presses', 1);

        $alert = ZoneAlert::sole();
        $this->assertSame(ZoneAlertSource::Button, $alert->source);
        $this->assertSame(ZoneAlertStatus::Pending, $alert->status);
        $this->assertNull($alert->claimed_by);
    }

    public function test_presses_within_two_minutes_are_grouped(): void
    {
        $id = $this->press()->json('data.id');
        $this->travel(90)->seconds();

        $this->press()->assertOk()->assertJsonPath('data.id', $id)->assertJsonPath('data.presses', 2);
        $this->assertSame(1, ZoneAlert::count());
    }

    public function test_a_press_after_two_minutes_is_a_new_alert(): void
    {
        $this->press();
        $this->travel(121)->seconds();

        $this->press()->assertCreated()->assertJsonPath('data.presses', 1);
        $this->assertSame(2, ZoneAlert::count());
    }

    public function test_a_missing_or_wrong_key_is_rejected(): void
    {
        $this->press(null)->assertUnauthorized();
        $this->press('otra-clave')->assertUnauthorized();
        $this->assertSame(0, ZoneAlert::count());
    }

    public function test_the_key_is_stored_hashed(): void
    {
        $this->assertNotSame(self::KEY, Zone::first()->alert_key_hash);
        $this->assertArrayNotHasKey('alert_key_hash', Zone::first()->toArray());
    }

    public function test_an_unknown_zone_is_a_404(): void
    {
        $this->press(self::KEY, 'no-existe')->assertNotFound();
    }

    public function test_presses_are_limited_per_zone(): void
    {
        config(['witness.zone_alerts_per_minute' => 2]);

        $this->press()->assertCreated();
        $this->press()->assertOk();
        $this->press()->assertTooManyRequests();
    }

    public function test_the_demo_route_can_be_explicitly_disabled(): void
    {
        config(['demo.zone_alerts_enabled' => false]);
        $this->getJson('/mando/zone-alerts')->assertNotFound();
        $this->demoPress()->assertNotFound();
        $this->assertSame(0, ZoneAlert::count());
    }

    public function test_the_enabled_demo_lists_real_zones_and_groups_anonymous_presses(): void
    {
        config(['demo.zone_alerts_enabled' => true]);
        Zone::create(['code' => 'entrada', 'name' => 'Entrada', 'type' => ZoneType::Entrance]);

        $this->getJson('/mando/zone-alerts')->assertExactJson(['data' => [
            ['code' => 'entrada', 'name' => 'Entrada'],
            ['code' => 'patio-pista-trasera', 'name' => 'Patio: pista trasera'],
        ]]);
        $this->postJson('/mando/zone-alerts', ['zone_code' => 'entrada'])->assertForbidden();
        $this->demoPress('no-existe')->assertNotFound();
        $this->demoPress('../entrada')->assertUnprocessable();
        $this->press(null, 'entrada')->assertUnauthorized();

        $id = $this->demoPress()->assertCreated()
            ->assertJsonPath('data.zone.code', 'entrada')
            ->json('data.id');
        $this->demoPress()->assertOk()->assertJsonPath('data.id', $id)->assertJsonPath('data.presses', 2);

        $alert = ZoneAlert::sole();
        $this->assertSame(ZoneAlertSource::Button, $alert->source);
        $this->assertSame(ZoneAlertStatus::Pending, $alert->status);
        $this->assertNull($alert->claimed_by);
    }

    private function demoPress(string $zone = 'entrada'): TestResponse
    {
        return $this->postJson('/mando/zone-alerts', ['zone_code' => $zone], ['X-Convive-Demo' => 'zone-alert']);
    }
}
