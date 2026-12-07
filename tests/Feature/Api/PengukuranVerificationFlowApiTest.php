<?php

namespace Tests\Feature\Api;

use App\Models\JenisImunisasi;
use App\Models\JenisVitamin;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\NonFunctional\NonFunctionalSchemaTrait;
use Tests\TestCase;

class PengukuranVerificationFlowApiTest extends TestCase
{
    use NonFunctionalSchemaTrait;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpNonFunctionalSchema();

        if (! Schema::hasColumn('balita', 'foto_profil')) {
            Schema::table('balita', function (Blueprint $table): void {
                $table->string('foto_profil', 255)->nullable();
            });
        }
        if (! Schema::hasColumn('pengukuran', 'posisi_pengukuran')) {
            Schema::table('pengukuran', function (Blueprint $table): void {
                $table->string('posisi_pengukuran')->nullable();
            });
        }
    }

    public function test_kader_measurement_only_appears_in_orang_tua_and_kms_after_bidan_verifies(): void
    {
        $this->travelTo('2026-12-04 10:00:00');

        $kader = $this->makeUser('Kader Melati', 'kader-flow@example.test', 'kader');
        $bidan = $this->makeUser('Bidan Mawar', 'bidan-flow@example.test', 'bidan');
        $ortuUser = $this->makeUser('Siti Aminah', 'ortu-flow@example.test', 'orang_tua');
        $orangTua = $this->makeOrangTua($ortuUser, '3512015203900111');
        $balita = $this->makeBalita($orangTua, 'Arka Putra Pratama', '3512010809260111', '2026-09-04');

        // Pengukuran lama bulan Oktober yang SUDAH terverifikasi
        $this->makeVerifiedPengukuran($balita, $kader, $bidan, '2026-10-04', 'normal', -0.25);

        $imunisasi = JenisImunisasi::create([
            'nama_imunisasi' => 'BCG',
            'deskripsi' => 'Imunisasi BCG',
        ]);
        $vitamin = JenisVitamin::create([
            'nama_vitamin' => 'Vitamin A Biru',
            'deskripsi' => 'Suplemen Vitamin A',
        ]);

        // 1. Kader submit pengukuran baru bulan November (dengan tanggal pilihan & imunisasi/vitamin)
        Sanctum::actingAs($kader);
        $storeResponse = $this->postJson("/api/kader/balita/{$balita->id}/pengukuran", [
            'tanggal_pengukuran' => '2026-11-10',
            'berat_badan' => '6.50',
            'tinggi_badan' => '61.20',
            'lingkar_lengan_atas' => '13.50',
            'lingkar_kepala' => '39.40',
            'jenis_imunisasi_id' => $imunisasi->id,
            'jenis_vitamin_id' => $vitamin->id,
        ])->assertCreated();

        $pengukuranBaruId = (int) $storeResponse->json('data.id');
        $this->assertGreaterThan(0, $pengukuranBaruId);

        // 2. SEBELUM diverifikasi Bidan:
        //    Orang Tua tidak boleh melihat pengukuran November maupun imunisasi/vitaminnya
        Sanctum::actingAs($ortuUser);
        $this->getJson('/api/ortu/dashboard')
            ->assertOk()
            ->assertJsonPath('data.anak_list.0.tanggal_ukur', '04 Okt 2026');

        $this->getJson("/api/ortu/monitoring?balita_id={$balita->id}")
            ->assertOk()
            ->assertJsonPath('data.pengukuran_terakhir.tanggal', '04 Okt 2026')
            ->assertJsonCount(1, 'data.growth_charts.tb-u.points');

        $this->getJson("/api/ortu/riwayat?anak_id={$balita->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.pengukuran')
            ->assertJsonPath('data.pengukuran_meta.total', 1)
            ->assertJsonCount(0, 'data.imunisasi')
            ->assertJsonPath('data.imunisasi_meta.total', 0);

        //    Profil & KMS Kader juga hanya menampilkan pengukuran terverifikasi (Oktober saja)
        Sanctum::actingAs($kader);
        $this->getJson("/api/kader/balita/{$balita->id}/kms")
            ->assertOk()
            ->assertJsonPath('data.pengukuran_total', 1)
            ->assertJsonCount(1, 'data.pengukuran')
            ->assertJsonPath('data.latest_pengukuran.tanggal', '04 Okt 2026')
            ->assertJsonPath('data.riwayat_layanan_total', 0);

        // 3. Bidan melihat antrean verifikasi dan melakukan submit verifikasi
        Sanctum::actingAs($bidan);
        $this->getJson('/api/bidan/verifikasi')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.pengukuran_id', $pengukuranBaruId);

        $this->postJson("/api/bidan/verifikasi/{$pengukuranBaruId}", [
            'tindak_lanjut' => 'tidak_perlu',
            'catatan_penyuluhan' => 'Pertumbuhan baik, lanjutkan ASI eksklusif.',
        ])->assertOk();

        // 4. SETELAH diverifikasi Bidan:
        //    Pengukuran terbaru November beserta imunisasi & vitamin muncul di Orang Tua & KMS
        Sanctum::actingAs($ortuUser);
        $this->getJson('/api/ortu/dashboard')
            ->assertOk()
            ->assertJsonPath('data.anak_list.0.tanggal_ukur', '10 Nov 2026')
            ->assertJsonPath('data.anak_list.0.berat_badan', 6.5);

        $this->getJson("/api/ortu/monitoring?balita_id={$balita->id}")
            ->assertOk()
            ->assertJsonPath('data.pengukuran_terakhir.tanggal', '10 Nov 2026')
            ->assertJsonPath('data.pengukuran_terakhir.is_verified', true)
            ->assertJsonCount(2, 'data.growth_charts.tb-u.points');

        $this->getJson("/api/ortu/riwayat?anak_id={$balita->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.pengukuran')
            ->assertJsonPath('data.pengukuran_meta.total', 2)
            ->assertJsonCount(2, 'data.imunisasi')
            ->assertJsonPath('data.imunisasi_meta.total', 2);

        Sanctum::actingAs($kader);
        $this->getJson("/api/kader/balita/{$balita->id}/kms")
            ->assertOk()
            ->assertJsonPath('data.pengukuran_total', 2)
            ->assertJsonPath('data.latest_pengukuran.tanggal', '10 Nov 2026')
            ->assertJsonPath('data.riwayat_layanan_total', 2);
    }

    public function test_rejecting_unverified_measurement_also_cleans_up_visit_services(): void
    {
        $this->travelTo('2026-12-04 10:00:00');

        $kader = $this->makeUser('Kader Melati', 'kader-rej@example.test', 'kader');
        $bidan = $this->makeUser('Bidan Mawar', 'bidan-rej@example.test', 'bidan');
        $ortuUser = $this->makeUser('Siti Aminah', 'ortu-rej@example.test', 'orang_tua');
        $orangTua = $this->makeOrangTua($ortuUser, '3512015203900222');
        $balita = $this->makeBalita($orangTua, 'Arka Putra Pratama', '3512010809260222', '2026-09-04');

        $imunisasi = JenisImunisasi::create([
            'nama_imunisasi' => 'BCG',
            'deskripsi' => 'Imunisasi BCG',
        ]);

        Sanctum::actingAs($kader);
        $pengukuranId = (int) $this->postJson("/api/kader/balita/{$balita->id}/pengukuran", [
            'tanggal_pengukuran' => '2026-11-10',
            'berat_badan' => '6.50',
            'tinggi_badan' => '61.20',
            'lingkar_lengan_atas' => '13.50',
            'lingkar_kepala' => '39.40',
            'jenis_imunisasi_id' => $imunisasi->id,
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs($bidan);
        $this->deleteJson("/api/bidan/verifikasi/{$pengukuranId}")->assertOk();

        $this->assertDatabaseCount('imunisasi_balita', 0);

        Sanctum::actingAs($ortuUser);
        $this->getJson("/api/ortu/riwayat?anak_id={$balita->id}")
            ->assertOk()
            ->assertJsonCount(0, 'data.pengukuran')
            ->assertJsonCount(0, 'data.imunisasi');
    }

    public function test_kader_options_returns_date_bounds_and_recorded_months_for_backdated_entry(): void
    {
        $this->travelTo('2026-12-04 10:00:00');

        $kader = $this->makeUser('Kader Melati', 'kader-opt@example.test', 'kader');
        $bidan = $this->makeUser('Bidan Mawar', 'bidan-opt@example.test', 'bidan');
        $ortuUser = $this->makeUser('Siti Aminah', 'ortu-opt@example.test', 'orang_tua');
        $orangTua = $this->makeOrangTua($ortuUser, '3512015203900333');
        $balita = $this->makeBalita($orangTua, 'Arka Putra Pratama', '3512010809260333', '2026-09-04');

        // Bulan Desember sudah tercatat, bulan November belum
        $this->makeVerifiedPengukuran($balita, $kader, $bidan, '2026-12-02');

        Sanctum::actingAs($kader);
        $this->getJson("/api/kader/pengukuran/options?balita_id={$balita->id}")
            ->assertOk()
            ->assertJsonPath('data.tanggal_pengukuran', '2026-12-04')
            ->assertJsonPath('data.tanggal_minimal', '2026-09-04')
            ->assertJsonPath('data.tanggal_maksimal', '2026-12-04')
            ->assertJsonPath('data.sudah_diukur_bulan_ini', true)
            ->assertJsonPath('data.bulan_tercatat', ['2026-12']);

        // Kader tetap bisa mencatat pengukuran untuk bulan November (tanggal mundur)
        $this->postJson("/api/kader/balita/{$balita->id}/pengukuran", [
            'tanggal_pengukuran' => '2026-11-15',
            'berat_badan' => '6.10',
            'tinggi_badan' => '60.50',
            'lingkar_lengan_atas' => '13.20',
            'lingkar_kepala' => '39.00',
        ])->assertCreated();

        // Dan ditolak bila mencoba tanggal lain di bulan Desember yang sudah tercatat
        $this->postJson("/api/kader/balita/{$balita->id}/pengukuran", [
            'tanggal_pengukuran' => '2026-12-04',
            'berat_badan' => '6.50',
            'tinggi_badan' => '61.50',
            'lingkar_lengan_atas' => '13.40',
            'lingkar_kepala' => '39.50',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['tanggal_pengukuran']);
    }
}
