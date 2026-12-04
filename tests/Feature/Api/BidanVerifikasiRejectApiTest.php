<?php

namespace Tests\Feature\Api;

use App\Models\Balita;
use App\Models\OrangTua;
use App\Models\Pengukuran;
use App\Models\Users;
use App\Models\Verifikasi;
use App\Services\KaderRejectionNotificationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BidanVerifikasiRejectApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        config()->set('services.fcm.enabled', false);
        $this->createTestSchema();
        Cache::forget(KaderRejectionNotificationService::CACHE_KEY);
    }

    public function test_bidan_can_reject_unverified_measurement_and_record_kader_notification(): void
    {
        $bidan = $this->createUser('Bidan Mawar', 'bidan');
        $kader = $this->createUser('Ibu Kader Melati', 'kader');
        $balita = $this->createBalita('Arka Putra Pratama', '3512010809260003');
        $pengukuran = $this->createPengukuran($balita, $kader, '2026-10-04');

        Sanctum::actingAs($bidan);

        $response = $this->deleteJson("/api/bidan/verifikasi/{$pengukuran->id}");

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.pengukuran_id', $pengukuran->id)
            ->assertJsonPath('data.notification.nama_balita', 'Arka Putra Pratama')
            ->assertJsonPath('data.notification.nik_balita', '3512010809260003');

        $this->assertDatabaseMissing('pengukuran', ['id' => $pengukuran->id]);

        $cached = Cache::get(KaderRejectionNotificationService::CACHE_KEY, []);
        $this->assertCount(1, $cached);
        $this->assertSame('Arka Putra Pratama', $cached[0]['nama_balita']);
        $this->assertSame('3512010809260003', $cached[0]['nik_balita']);
        $this->assertSame([], $cached[0]['read_by']);
    }

    public function test_bidan_cannot_reject_already_verified_measurement(): void
    {
        $bidan = $this->createUser('Bidan Mawar', 'bidan');
        $kader = $this->createUser('Ibu Kader Melati', 'kader');
        $balita = $this->createBalita('Arka Putra Pratama', '3512010809260003');
        $pengukuran = $this->createPengukuran($balita, $kader, '2026-10-04');

        Verifikasi::create([
            'pengukuran_id' => $pengukuran->id,
            'bidan_id' => $bidan->id,
            'tanggal_verifikasi' => now('Asia/Jakarta'),
            'status' => 'terverifikasi',
            'tindak_lanjut' => 'tidak_perlu',
        ]);

        Sanctum::actingAs($bidan);

        $this->deleteJson("/api/bidan/verifikasi/{$pengukuran->id}")
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Pengukuran yang sudah terverifikasi tidak dapat ditolak.');

        $this->assertDatabaseHas('pengukuran', ['id' => $pengukuran->id]);
        $this->assertFalse(Cache::has(KaderRejectionNotificationService::CACHE_KEY));
    }

    public function test_rejecting_missing_measurement_returns_404(): void
    {
        $bidan = $this->createUser('Bidan Mawar', 'bidan');
        Sanctum::actingAs($bidan);

        $this->deleteJson('/api/bidan/verifikasi/999999')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Data pengukuran tidak ditemukan.');
    }

    #[TestWith(['kader'])]
    #[TestWith(['orang_tua'])]
    public function test_non_bidan_roles_cannot_reject_measurement(string $role): void
    {
        $actor = $this->createUser('Pengguna Lain', $role);
        $kader = $this->createUser('Ibu Kader Melati', 'kader');
        $balita = $this->createBalita('Arka Putra Pratama', '3512010809260003');
        $pengukuran = $this->createPengukuran($balita, $kader, '2026-10-04');

        Sanctum::actingAs($actor);

        $this->deleteJson("/api/bidan/verifikasi/{$pengukuran->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('pengukuran', ['id' => $pengukuran->id]);
    }

    public function test_guest_cannot_reject_measurement(): void
    {
        $this->deleteJson('/api/bidan/verifikasi/1')
            ->assertUnauthorized();
    }

    private function createUser(string $nama, string $role): Users
    {
        static $counter = 1;
        $counter++;

        return Users::create([
            'nama' => $nama,
            'email' => "bidan_reject_{$counter}@prevanta.test",
            'password' => Hash::make('password123'),
            'no_hp' => '081234567890',
            'role' => $role,
        ]);
    }

    private function createBalita(string $nama, string $nik): Balita
    {
        $ortuUser = $this->createUser('Siti Aminah', 'orang_tua');
        $orangTua = OrangTua::create([
            'users_id' => $ortuUser->id,
            'nik' => '3512015203900001',
            'jenis_kelamin' => 'P',
            'hubungan_dengan_balita' => 'orangtua',
            'alamat' => 'Desa Rowo Indah',
        ]);

        return Balita::create([
            'orang_tua_id' => $orangTua->id,
            'nama' => $nama,
            'nik' => $nik,
            'tanggal_lahir' => '2026-07-04',
            'jenis_kelamin' => 'L',
            'alamat' => 'Desa Rowo Indah',
        ]);
    }

    private function createPengukuran(Balita $balita, Users $kader, string $tanggal): Pengukuran
    {
        return Pengukuran::create([
            'balita_id' => $balita->id,
            'kader_id' => $kader->id,
            'tanggal_pengukuran' => $tanggal,
            'berat_badan' => 4.38,
            'tinggi_badan' => 54.46,
            'posisi_pengukuran' => 'terlentang',
            'lingkar_kepala' => 37.24,
            'lingkar_lengan_atas' => 11.72,
            'z_score' => -0.10,
            'status_pertumbuhan' => 'normal',
        ]);
    }

    private function createTestSchema(): void
    {
        Schema::dropIfExists('verifikasi');
        Schema::dropIfExists('pengukuran');
        Schema::dropIfExists('balita');
        Schema::dropIfExists('orang_tua');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('no_hp')->nullable();
            $table->string('role');
            $table->timestamps();
        });

        Schema::create('orang_tua', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('users_id');
            $table->string('nik')->nullable();
            $table->string('jenis_kelamin')->nullable();
            $table->string('hubungan_dengan_balita')->nullable();
            $table->string('alamat')->nullable();
            $table->string('foto_profil')->nullable();
        });

        Schema::create('balita', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('orang_tua_id');
            $table->string('nama');
            $table->string('nik')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('jenis_kelamin')->nullable();
            $table->string('alamat')->nullable();
        });

        Schema::create('pengukuran', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('balita_id');
            $table->foreignId('kader_id');
            $table->date('tanggal_pengukuran');
            $table->decimal('berat_badan', 5, 2)->nullable();
            $table->decimal('tinggi_badan', 5, 2)->nullable();
            $table->string('posisi_pengukuran')->nullable();
            $table->decimal('lingkar_kepala', 5, 2)->nullable();
            $table->decimal('lingkar_lengan_atas', 5, 2)->nullable();
            $table->decimal('z_score', 5, 2)->nullable();
            $table->string('status_pertumbuhan')->nullable();
        });

        Schema::create('verifikasi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pengukuran_id');
            $table->foreignId('bidan_id');
            $table->dateTime('tanggal_verifikasi')->nullable();
            $table->string('status')->default('menunggu');
            $table->string('tindak_lanjut')->nullable();
            $table->text('catatan_penyuluhan')->nullable();
        });
    }
}
