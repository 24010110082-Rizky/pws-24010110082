<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $user;

    private Province $province;

    private City $city;

    private string $log;

    protected function setUp(): void
    {
        parent::setUp();

        // Arahkan audit log ke file sementara sejak awal, supaya data awal
        // test tidak masuk ke audit log asli di storage/logs.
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

        // Mulai merekam dari nol: data awal di atas tidak dihitung
        $this->log = $this->captureLog('audit');
    }

    public function test_perubahan_city_tercatat_di_audit_log(): void
    {
        $this->actingAs($this->operator, 'api')
            ->patchJson("/api/cities/{$this->city->id}", ['name' => 'Kota Mataram'])
            ->assertOk();

        $lines = $this->logLines($this->log);

        $this->assertCount(1, $lines);
        $this->assertSame('city.updated', $lines[0]['message']);
        $this->assertSame($this->operator->id, $lines[0]['context']['user_id']);
        $this->assertSame($this->city->id, $lines[0]['context']['id']);
        $this->assertSame(
            ['name' => ['old' => 'Mataram', 'new' => 'Kota Mataram']],
            $lines[0]['context']['changes'],
        );
    }

    public function test_city_baru_tercatat_dengan_semua_kolom_old_null(): void
    {
        $this->actingAs($this->admin, 'api')
            ->postJson('/api/cities', [
                'province_id' => $this->province->id,
                'code' => '99.99',
                'name' => 'Kota Uji',
            ])
            ->assertCreated();

        $lines = $this->logLines($this->log);

        $this->assertCount(1, $lines);
        $this->assertSame('city.created', $lines[0]['message']);
        $this->assertSame(['old' => null, 'new' => '99.99'], $lines[0]['context']['changes']['code']);
        $this->assertSame(['old' => null, 'new' => 'Kota Uji'], $lines[0]['context']['changes']['name']);
        $this->assertArrayNotHasKey('created_at', $lines[0]['context']['changes']);
    }

    public function test_hapus_lalu_restore_menulis_tepat_dua_baris(): void
    {
        $this->actingAs($this->operator, 'api')
            ->deleteJson("/api/cities/{$this->city->id}")
            ->assertNoContent();

        $this->actingAs($this->admin, 'api')
            ->postJson("/api/cities/{$this->city->id}/restore")
            ->assertOk();

        $messages = array_column($this->logLines($this->log), 'message');

        $this->assertSame(['city.deleted', 'city.restored'], $messages);
    }

    public function test_request_yang_ditolak_tidak_menulis_audit_log(): void
    {
        // 403: user biasa mencoba mengubah city
        $this->actingAs($this->user, 'api')
            ->patchJson("/api/cities/{$this->city->id}", ['name' => 'Ditolak'])
            ->assertForbidden();

        // 422: operator mengirim data tidak valid
        $this->actingAs($this->operator, 'api')
            ->postJson('/api/cities', [])
            ->assertUnprocessable();

        $this->assertCount(0, $this->logLines($this->log));
    }
}