<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\District;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestoreTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $user;

    private Province $province;

    private City $city;

    private District $district;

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
        $this->district = District::create([
            'city_id' => $this->city->id,
            'code' => '52.71.01',
            'name' => 'Ampenan',
        ]);
    }

    public function test_admin_memulihkan_city_yang_terhapus(): void
    {
        $this->city->delete();
        $this->assertSoftDeleted($this->city);

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.id', $this->city->id)
            ->assertJsonPath('data.code', '52.71');

        $this->assertNotSoftDeleted($this->city);
    }

    public function test_user_dan_operator_ditolak_memulihkan_dan_data_tetap_terhapus(): void
    {
        $this->district->delete();

        $this->actingAs($this->user, 'api')
            ->postJson("/api/districts/{$this->district->id}/restore")
            ->assertForbidden();

        $this->actingAs($this->operator, 'api')
            ->postJson("/api/districts/{$this->district->id}/restore")
            ->assertForbidden();

        $this->assertSoftDeleted($this->district);
    }

    public function test_restore_data_yang_tidak_ada_atau_masih_aktif_dibalas_404(): void
    {
        // ID yang tidak ada
        $this->actingAs($this->admin, 'api')
            ->postJson('/api/cities/99999/restore')
            ->assertNotFound()
            ->assertJson(['message' => 'Data not found.']);

        // City yang masih aktif (tidak sedang terhapus)
        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertNotFound();
    }

    public function test_city_tidak_bisa_dipulihkan_kalau_province_induknya_terhapus(): void
    {
        $this->district->delete();
        $this->city->delete();
        $this->province->delete();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertConflict()
            ->assertJson(['message' => 'Province is deleted.']);

        $this->assertSoftDeleted($this->city);
    }

    public function test_district_dipulihkan_jika_city_aktif_dan_ditolak_jika_city_terhapus(): void
    {
        $this->district->delete();

        // City masih aktif: district berhasil dipulihkan
        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$this->district->id}/restore")
            ->assertOk()
            ->assertJsonPath('data.code', '52.71.01');

        $this->assertNotSoftDeleted($this->district);

        // City dihapus: district yang terhapus tidak bisa dipulihkan
        $this->district->delete();
        $this->city->delete();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/districts/{$this->district->id}/restore")
            ->assertConflict()
            ->assertJson(['message' => 'City is deleted.']);

        $this->assertSoftDeleted($this->district);
    }
}