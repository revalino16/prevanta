<?php

namespace Tests\Feature\Api;

use App\Models\ImunisasiBalita;
use App\Models\Jadwal;
use App\Models\JenisImunisasi;
use App\Models\JenisVitamin;
use App\Models\VitaminBalita;
use Carbon\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\NonFunctional\NonFunctionalSchemaTrait;
use Tests\TestCase;

class AnakkuApiTest extends TestCase
{
    use NonFunctionalSchemaTrait;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpNonFunctionalSchema();
    }

    public function test_new_orang_tua_without_children_does_not_receive_other_parents_children(): void
    {
        // Orang tua pertama di database yang sudah memiliki 2 balita (seperti seeder)
        $kader = $this->makeUser('Kader Sari', 'kader@example.test', 'kader');
        $bidan = $this->makeUser('Bidan Dewi', 'bidan@example.test', 'bidan');
        $existingParentUser = $this->makeUser('Siti Aminah', 'siti@example.test', 'orang_tua');
        $existingParent = $this->makeOrangTua($existingParentUser, '3512015203900001');

        $rayyan = $this->makeBalita($existingParent, 'Muhammad Rayyan Al-Fatih', '3512011205240001');
        $this->makeBalita($existingParent, 'Aisyah Humaira', '3512015508250002');
        $this->makeVerifiedPengukuran($rayyan, $kader, $bidan, Carbon::today()->subDays(3)->toDateString());

        Jadwal::create([
            'users_id' => $kader->id,
            'jenis_kegiatan' => 'Bulan Imunisasi & Pembagian Vitamin A',
            'tanggal' => Carbon::today()->addDays(5)->toDateString(),
            'lokasi' => 'Puskesmas Pembantu Sukamaju',
            'keterangan' => 'Pemberian vitamin A dan imunisasi lengkap.',
        ]);

        // Akun orang tua baru tanpa balita
        $newParentUser = $this->makeUser('Ahmad', 'ahmad@example.test', 'orang_tua');
        $this->makeOrangTua($newParentUser, '3512090707070002');

        Sanctum::actingAs($newParentUser);

        // 1. Dashboard (/api/ortu/dashboard dan /api/orangtua/dashboard)
        foreach (['/api/ortu/dashboard', '/api/orangtua/dashboard'] as $endpoint) {
            $this->getJson($endpoint)
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.sapaan_keluarga', 'Ahmad!')
                ->assertJsonPath('data.notif_count', 1)
                ->assertJsonCount(0, 'data.anak_list');
        }

        // 2. Riwayat (/api/ortu/riwayat dan /api/orangtua/riwayat)
        foreach (['/api/ortu/riwayat', '/api/orangtua/riwayat'] as $endpoint) {
            $this->getJson($endpoint)
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.notif_count', 1)
                ->assertJsonPath('data.anak_aktif', null)
                ->assertJsonCount(0, 'data.daftar_anak')
                ->assertJsonCount(0, 'data.pengukuran')
                ->assertJsonCount(0, 'data.imunisasi');
        }

        // 3. Monitoring / KMS (/api/ortu/monitoring, termasuk jika mencoba mengakses balita_id orang lain)
        $this->getJson('/api/ortu/monitoring')
            ->assertNotFound()
            ->assertJsonPath('success', false);

        $this->getJson('/api/ortu/monitoring?balita_id='.$rayyan->id)
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_orang_tua_only_sees_own_children_and_cannot_access_other_child_in_monitoring(): void
    {
        $kader = $this->makeUser('Kader Sari', 'kader@example.test', 'kader');
        $bidan = $this->makeUser('Bidan Dewi', 'bidan@example.test', 'bidan');

        $parentAUser = $this->makeUser('Siti Aminah', 'siti@example.test', 'orang_tua');
        $parentA = $this->makeOrangTua($parentAUser, '3512015203900001');
        $childA = $this->makeBalita($parentA, 'Muhammad Rayyan Al-Fatih', '3512011205240001');
        $this->makeVerifiedPengukuran($childA, $kader, $bidan, Carbon::today()->subDays(2)->toDateString());

        $parentBUser = $this->makeUser('Budi Santoso', 'budi@example.test', 'orang_tua');
        $parentB = $this->makeOrangTua($parentBUser, '3512015203900002');
        $childB = $this->makeBalita($parentB, 'Nadia Putri', '3512015508250099');

        Sanctum::actingAs($parentAUser);

        $this->getJson('/api/ortu/dashboard')
            ->assertOk()
            ->assertJsonCount(1, 'data.anak_list')
            ->assertJsonPath('data.anak_list.0.id', $childA->id)
            ->assertJsonPath('data.anak_list.0.nama', 'Muhammad Rayyan Al-Fatih');

        $this->getJson('/api/ortu/riwayat')
            ->assertOk()
            ->assertJsonCount(1, 'data.daftar_anak')
            ->assertJsonPath('data.anak_aktif.id', $childA->id);

        $this->getJson('/api/ortu/monitoring?balita_id='.$childA->id)
            ->assertOk()
            ->assertJsonPath('data.id', $childA->id);

        // Tidak boleh mengakses balita milik orang tua lain
        $this->getJson('/api/ortu/monitoring?balita_id='.$childB->id)
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_monitoring_returns_full_growth_charts_with_adaptive_point_metrics_for_five_year_old_child(): void
    {
        $kader = $this->makeUser('Kader Sari', 'kader-kms@example.test', 'kader');
        $bidan = $this->makeUser('Bidan Dewi', 'bidan-kms@example.test', 'bidan');
        $parentUser = $this->makeUser('Siti Aminah', 'siti-kms@example.test', 'orang_tua');
        $parent = $this->makeOrangTua($parentUser, '3512015203900099');

        $birthDate = Carbon::today()->subMonths(60)->startOfDay();
        $balita = $this->makeBalita(
            $parent,
            'Muhammad Rayyan Al-Fatih',
            '3512011205210099',
            $birthDate->toDateString(),
        );

        for ($month = 1; $month <= 60; $month++) {
            $pengukuran = $this->makeVerifiedPengukuran(
                $balita,
                $kader,
                $bidan,
                $birthDate->copy()->addMonths($month)->toDateString(),
            );
            $pengukuran->update([
                'tinggi_badan' => round(53.0 + ($month * 0.94), 1),
                'berat_badan' => round(4.2 + ($month * 0.24), 1),
            ]);
        }

        Sanctum::actingAs($parentUser);

        $response = $this->getJson('/api/ortu/monitoring?balita_id='.$balita->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(60, 'data.growth_charts.tb-u.points')
            ->assertJsonCount(60, 'data.growth_charts.bb-u.points')
            ->assertJsonCount(60, 'data.growth_charts.bb-tb.points')
            ->assertJsonPath('data.growth_charts.tb-u.pointDensity', 'medium')
            ->assertJsonPath('data.growth_charts.bb-u.pointDensity', 'medium')
            ->assertJsonPath('data.growth_charts.bb-tb.pointDensity', 'dense')
            ->assertJsonPath('data.growth_charts.tb-u.points.59.isLatest', true)
            ->assertJsonPath('data.growth_charts.bb-u.points.59.isLatest', true)
            ->assertJsonPath('data.growth_charts.bb-tb.points.59.isLatest', true)
            ->assertJsonPath('data.growth_charts.tb-u.points.0.isLatest', false);

        // Pastikan payload legacy 'charts' tetap tersedia (backward-compatible)
        $response->assertJsonCount(60, 'data.charts.tb-u');
    }

    public function test_riwayat_paginates_60_month_measurements_and_immunizations_accurately(): void
    {
        $kader = $this->makeUser('Kader Sari', 'kader-riw@example.test', 'kader');
        $bidan = $this->makeUser('Bidan Dewi', 'bidan-riw@example.test', 'bidan');
        $parentUser = $this->makeUser('Ibu Aminah', 'aminah-riw@example.test', 'orang_tua');
        $parent = $this->makeOrangTua($parentUser, '3512015203900077');

        $birthDate = Carbon::today()->subMonths(60)->startOfDay();
        $balita = $this->makeBalita(
            $parent,
            'Muhammad Rayyan Al-Fatih',
            '3512011205210077',
            $birthDate->toDateString(),
        );

        for ($month = 1; $month <= 60; $month++) {
            $status = $month === 60 ? 'pendek' : 'normal';
            $this->makeVerifiedPengukuran(
                $balita,
                $kader,
                $bidan,
                $birthDate->copy()->addMonths($month)->toDateString(),
                $status,
                $status === 'pendek' ? -2.35 : -0.40,
            );
        }

        $jenisImunisasi = JenisImunisasi::create([
            'nama_imunisasi' => 'Polio',
            'deskripsi' => 'Vaksin polio rutin',
        ]);
        $jenisVitamin = JenisVitamin::create([
            'nama_vitamin' => 'Vitamin A',
            'deskripsi' => 'Kapsul Vitamin A',
        ]);

        for ($i = 1; $i <= 7; $i++) {
            ImunisasiBalita::create([
                'balita_id' => $balita->id,
                'jenis_imunisasi_id' => $jenisImunisasi->id,
                'kader_id' => $kader->id,
                'tanggal_pemberian' => $birthDate->copy()->addMonths($i * 2)->toDateString(),
                'status' => 'sudah_diberikan',
            ]);
        }
        for ($i = 1; $i <= 6; $i++) {
            VitaminBalita::create([
                'balita_id' => $balita->id,
                'jenis_vitamin_id' => $jenisVitamin->id,
                'kader_id' => $kader->id,
                'tanggal_pemberian' => $birthDate->copy()->addMonths(($i * 3) + 1)->toDateString(),
                'status' => 'sudah_diberikan',
            ]);
        }

        Sanctum::actingAs($parentUser);

        // Halaman 1 default: 10 pengukuran terbaru, item 0 terbaru = true, item 1 terbaru = false
        $page1 = $this->getJson('/api/ortu/riwayat?anak_id='.$balita->id)
            ->assertOk()
            ->assertJsonCount(10, 'data.pengukuran')
            ->assertJsonPath('data.pengukuran.0.terbaru', true)
            ->assertJsonPath('data.pengukuran.1.terbaru', false)
            ->assertJsonPath('data.pengukuran_meta.current_page', 1)
            ->assertJsonPath('data.pengukuran_meta.last_page', 6)
            ->assertJsonPath('data.pengukuran_meta.per_page', 10)
            ->assertJsonPath('data.pengukuran_meta.total', 60)
            ->assertJsonPath('data.pengukuran_meta.from', 1)
            ->assertJsonPath('data.pengukuran_meta.to', 10)
            ->assertJsonPath('data.status_pendampingan', 'Intervensi Gizi Aktif')
            ->assertJsonCount(10, 'data.imunisasi')
            ->assertJsonPath('data.imunisasi_meta.current_page', 1)
            ->assertJsonPath('data.imunisasi_meta.last_page', 2)
            ->assertJsonPath('data.imunisasi_meta.total', 13);

        // Halaman 2: item 0 TIDAK boleh ditandai terbaru = true, status_pendampingan tetap dari data terbaru
        $this->getJson('/api/ortu/riwayat?anak_id='.$balita->id.'&page=2&imunisasi_page=2')
            ->assertOk()
            ->assertJsonCount(10, 'data.pengukuran')
            ->assertJsonPath('data.pengukuran.0.terbaru', false)
            ->assertJsonPath('data.pengukuran_meta.current_page', 2)
            ->assertJsonPath('data.pengukuran_meta.from', 11)
            ->assertJsonPath('data.pengukuran_meta.to', 20)
            ->assertJsonPath('data.status_pendampingan', 'Intervensi Gizi Aktif')
            ->assertJsonCount(3, 'data.imunisasi')
            ->assertJsonPath('data.imunisasi_meta.current_page', 2)
            ->assertJsonPath('data.imunisasi_meta.from', 11)
            ->assertJsonPath('data.imunisasi_meta.to', 13);

        $this->assertNotSame(
            $page1->json('data.pengukuran.0.usia_bulan'),
            $this->getJson('/api/ortu/riwayat?anak_id='.$balita->id.'&page=6')->json('data.pengukuran.0.usia_bulan'),
        );
    }
}
