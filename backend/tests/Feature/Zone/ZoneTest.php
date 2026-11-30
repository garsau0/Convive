<?php

namespace Tests\Feature\Zone;

use App\Enums\ZoneType;
use App\Models\Zone\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsesBracelet;
use Tests\TestCase;

class ZoneTest extends TestCase
{
    use RefreshDatabase;
    use UsesBracelet;

    private function createZones(): void
    {
        Zone::create(['code' => 'patio-pista', 'name' => 'Patio: pista', 'type' => ZoneType::Playground, 'nearest_help' => 'Conserjería está al lado de la puerta azul.']);
        Zone::create(['code' => 'comedor', 'name' => 'Comedor', 'type' => ZoneType::Canteen]);
    }

    public function test_zones_are_listed_by_name_in_the_contract_shape(): void
    {
        $this->createZones();

        $this->withToken($this->braceletToken())->getJson('/api/v1/zones')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', 'comedor')
            ->assertJsonPath('data.1.type', 'playground')
            ->assertJsonStructure(['data' => [['code', 'name', 'type', 'pictogram_url', 'nearest_help']]]);
    }

    public function test_a_zone_is_found_by_its_code(): void
    {
        $this->createZones();

        $this->withToken($this->braceletToken())->getJson('/api/v1/zones/patio-pista')
            ->assertOk()
            ->assertJsonPath('data.name', 'Patio: pista')
            ->assertJsonPath('data.nearest_help', 'Conserjería está al lado de la puerta azul.');
    }

    public function test_an_unknown_zone_is_a_404_that_does_not_leak_class_names(): void
    {
        $response = $this->withToken($this->braceletToken())->getJson('/api/v1/zones/no-existe');

        $response->assertNotFound()->assertJsonPath('message', 'Not Found.');
    }

    public function test_zones_need_a_bracelet_token(): void
    {
        $this->getJson('/api/v1/zones')->assertUnauthorized();
    }
}
