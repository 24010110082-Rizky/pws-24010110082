<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CityApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $user;

    private Province $province;

    private City $city;

    protected function setUp(): void
    {
        parent::setUp();

        // Audit log test diarahkan ke file sementara, supaya audit log asli tidak tercemar
        $this->captureLog('audit');

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->user = User::factory()->create(['role' => 'user']);

        $this->province = Province::create(['code' => 'NTB', 'name' => 'Nusa Tenggara Barat']);
        $this->city = City::create([
            'province_id' => $this->province->id,
            'code' => '52.71',
            'name' => 'Mataram',
        ]);
    }

    public function test_semua_endpoint_wilayah_menolak_request_tanpa_token(): void
    {
        $this->getJson('/api/cities')->assertUnauthorized();
        $this->getJson("/api/cities/{$this->city->id}")->assertUnauthorized();
        $this->getJson("/api/provinces/{$this->province->id}/cities")->assertUnauthorized();
        $this->getJson("/api/cities/{$this->city->id}/districts")->assertUnauthorized();
        $this->getJson('/api/districts')->assertUnauthorized();
        $this->postJson('/api/cities', [])->assertUnauthorized();
        $this->postJson("/api/cities/{$this->city->id}/restore")->assertUnauthorized();
        $this->postJson('/api/districts/1/restore')->assertUnauthorized();
    }

    public function test_user_boleh_membaca_tetapi_ditolak_menulis_city(): void
    {
        $this->actingAs($this->user, 'api')
            ->getJson('/api/cities')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($this->user, 'api')
            ->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => '99.99',
                'name' => 'Kota Uji',
            ])
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->patchJson("/api/cities/{$this->city->id}", ['name' => 'Diubah user'])
            ->assertForbidden();

        $this->actingAs($this->user, 'api')
            ->deleteJson("/api/cities/{$this->city->id}")
            ->assertForbidden();

        // Data tidak berubah sama sekali
        $this->assertDatabaseMissing('cities', ['code' => '99.99']);
        $this->assertDatabaseHas('cities', ['id' => $this->city->id, 'name' => 'Mataram']);
        $this->assertNotSoftDeleted($this->city);
    }

    public function test_operator_boleh_menambah_mengubah_dan_menghapus_city(): void
    {
        $id = $this->actingAs($this->operator, 'api')
            ->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => '99.99',
                'name' => 'Kota Uji',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($this->operator, 'api')
            ->patchJson("/api/cities/{$id}", ['name' => 'Kota Uji Baru'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Kota Uji Baru')
            ->assertJsonPath('data.code', '99.99');

        $this->actingAs($this->operator, 'api')
            ->deleteJson("/api/cities/{$id}")
            ->assertNoContent();

        $this->assertSoftDeleted('cities', ['id' => $id]);
    }

    public function test_induk_yang_masih_punya_anak_tidak_boleh_dihapus_409(): void
    {
        District::create([
            'city_id' => $this->city->id,
            'code' => '52.71.01',
            'name' => 'Ampenan',
        ]);

        // City yang masih punya district
        $this->actingAs($this->operator, 'api')
            ->deleteJson("/api/cities/{$this->city->id}")
            ->assertConflict()
            ->assertJson(['message' => 'City still has districts.']);

        // Province yang masih punya city
        $this->actingAs($this->admin, 'api')
            ->deleteJson("/api/provinces/{$this->province->id}")
            ->assertConflict()
            ->assertJson(['message' => 'Province still has cities.']);

        $this->assertNotSoftDeleted($this->city);
        $this->assertNotSoftDeleted($this->province);
    }
}