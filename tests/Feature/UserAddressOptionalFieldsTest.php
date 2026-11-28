<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\City;
use App\Models\Governorate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAddressOptionalFieldsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['phone' => '0991112233']);
        $this->actingAs($this->user, 'user');

        $governorate = Governorate::create(['name' => ['en' => 'Damascus'], 'is_active' => true]);
        $city = City::create(['name' => ['en' => 'Damascus'], 'governorate_id' => $governorate->id]);
        $this->area = Area::create([
            'name' => ['en' => 'Center'],
            'city_id' => $city->id,
            'base_fee' => 0,
        ]);
    }

    public function test_store_accepts_omitted_optional_fields_and_fills_phone_from_user(): void
    {
        $response = $this->postJson('/api/user/addresses', [
            'label' => 'Home',
            'area_id' => $this->area->id,
            'lat' => 33.5138,
            'lng' => 36.2765,
        ])->assertOk();

        $response->assertJsonPath('data.label', 'Home')
            ->assertJsonPath('data.contact_phone', '0991112233')
            ->assertJsonPath('data.street_name', null)
            ->assertJsonPath('data.nearest_landmark', null);

        $this->assertDatabaseHas('user_addresses', [
            'user_id' => $this->user->id,
            'label' => 'Home',
            'contact_phone' => '0991112233',
            'street_name' => null,
            'nearest_landmark' => null,
        ]);
    }

    public function test_store_accepts_null_and_empty_string_for_optional_fields(): void
    {
        $this->postJson('/api/user/addresses', [
            'label' => 'Work',
            'area_id' => $this->area->id,
            'street_name' => '',
            'nearest_landmark' => null,
            'contact_phone' => '',
            'lat' => 33.5,
            'lng' => 36.3,
        ])->assertOk()
            ->assertJsonPath('data.contact_phone', '0991112233')
            ->assertJsonPath('data.street_name', null)
            ->assertJsonPath('data.nearest_landmark', null);
    }

    public function test_store_requires_label_area_and_coordinates(): void
    {
        $this->postJson('/api/user/addresses', [
            'street_name' => 'Optional street',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['label', 'area_id', 'lat', 'lng']);
    }

    public function test_patch_accepts_empty_optional_fields_without_clearing_phone_to_null(): void
    {
        $address = $this->user->addresses()->create([
            'label' => 'Home',
            'area_id' => $this->area->id,
            'street_name' => 'Old street',
            'nearest_landmark' => 'Old landmark',
            'contact_phone' => '0990000000',
            'lat' => 33.1,
            'lng' => 36.1,
        ]);

        $this->patchJson("/api/user/addresses/{$address->id}", [
            'label' => 'Home 2',
            'area_id' => $this->area->id,
            'street_name' => '',
            'nearest_landmark' => '',
            'contact_phone' => '',
            'lat' => 33.2,
            'lng' => 36.2,
        ])->assertOk()
            ->assertJsonPath('data.label', 'Home 2')
            ->assertJsonPath('data.street_name', null)
            ->assertJsonPath('data.nearest_landmark', null)
            ->assertJsonPath('data.contact_phone', '0990000000');
    }
}
