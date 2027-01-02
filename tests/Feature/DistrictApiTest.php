<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DistrictApiTest extends TestCase
{
    use RefreshDatabase;

    private User $operator;

    private User $user;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        // Audit log test diarahkan ke file sementara, supaya audit log asli tidak tercemar
        $this->captureLog('audit');

        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->user = User::factory()->create(['role' => 'user']);

        $province = Province::create(['code' => 'NTB', 'name' => 'Nusa Tenggara Barat']);
        $this->city = City::create([
            'province_id' => $province->id,
            'code' => '52.71',
            'name' => 'Mataram',
        ]);
    }

    public function test_operator_menambah_district_dan_data_tidak_valid_dibalas_422(): void
    {
        $this->actingAs($this->operator, 'api')
            ->postJson('/api/districts', [
                'city_id' => $this->city->id,
                'code' => '52.71.01',
                'name' => 'Ampenan',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', '52.71.01');

        // Kode kembar
        $this->actingAs($this->operator, 'api')
            ->postJson('/api/districts', [
                'city_id' => $this->city->id,
                'code' => '52.71.01',
                'name' => 'Kembar',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        // City induk tidak ada
        $this->actingAs($this->operator, 'api')
            ->postJson('/api/districts', [
                'city_id' => 99999,
                'code' => '99.99.99',
                'name' => 'Tanpa induk',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['city_id']);
    }

    public function test_user_boleh_membaca_tetapi_ditolak_menulis_district(): void
    {
        $district = District::create([
            'city_id' => $this->city->id,
            'code' => '52.71.01',
            'name' => 'Ampenan',
        ]);

        $this->actingAs($this->user, 'api')
            ->getJson('/api/districts')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($this->user, 'api')
            ->postJson('/api/districts', [
                'city_id' => $this->city->id,
                'code' => '99.99.99',
                'name' => 'Ditolak',
            ])
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->deleteJson("/api/districts/{$district->id}")
            ->assertForbidden();

        $this->assertDatabaseMissing('districts', ['code' => '99.99.99']);
        $this->assertNotSoftDeleted($district);
    }

    public function test_daftar_district_per_city_diurutkan_berdasarkan_kode_dan_city_tidak_ada_404(): void
    {
        // Sengaja dibuat terbalik untuk membuktikan urutan berdasarkan kode
        District::create(['city_id' => $this->city->id, 'code' => '52.71.02', 'name' => 'Mataram Kedua']);
        District::create(['city_id' => $this->city->id, 'code' => '52.71.01', 'name' => 'Ampenan']);

        $this->actingAs($this->user, 'api')
            ->getJson("/api/cities/{$this->city->id}/districts")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', '52.71.01');

        $this->actingAs($this->user, 'api')
            ->getJson('/api/cities/99999/districts')
            ->assertNotFound()
            ->assertJson(['message' => 'Data not found.']);
    }
}