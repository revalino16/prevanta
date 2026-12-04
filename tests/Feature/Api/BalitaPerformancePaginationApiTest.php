<?php

namespace Tests\Feature\Api;

use App\Models\ImunisasiBalita;
use App\Models\JenisImunisasi;
use App\Models\JenisVitamin;
use App\Models\VitaminBalita;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\NonFunctional\NonFunctionalSchemaTrait;
use Tests\TestCase;

class BalitaPerformancePaginationApiTest extends TestCase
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
    }

    public function test_monitoring_balita_defaults_to_10_items_per_page_for_kader_and_bidan(): void
    {
        $kader = $this->makeUser('Kader Sari', 'kader-mon@example.test', 'kader');
        $bidan = $this->makeUser('Bidan Dewi', 'bidan-mon@example.test', 'bidan');
        $parentUser = $this->makeUser('Ibu Rina', 'rina-mon@example.test', 'orang_tua');
        $parent = $this->makeOrangTua($parentUser, '3512015203900088');

        for ($i = 1; $i <= 25; $i++) {
            $nik = '351209010124'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $balita = $this->makeBalita($parent, sprintf('Balita %02d', $i), $nik);
            $status = $i <= 12 ? 'pendek' : 'normal';
            $this->makeVerifiedPengukuran(
                $balita,
                $kader,
                $bidan,
                Carbon::today()->subDays($i)->toDateString(),
                $status,
                $status === 'pendek' ? -2.3 : -0.2,
            );
        }

        // Kader: default halaman 1 = 10 item, last_page = 3, from = 1, to = 10
        Sanctum::actingAs($kader);
        $this->getJson('/api/kader/monitoring-balita')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(10, 'data.balita')
            ->assertJsonPath('data.meta.current_page', 1)
            ->assertJsonPath('data.meta.last_page', 3)
            ->assertJsonPath('data.meta.per_page', 10)
            ->assertJsonPath('data.meta.total', 25)
            ->assertJsonPath('data.meta.from', 1)
            ->assertJsonPath('data.meta.to', 10);

        // Kader: halaman 3 = sisa 5 item
        $this->getJson('/api/kader/monitoring-balita?page=3')
            ->assertOk()
            ->assertJsonCount(5, 'data.balita')
            ->assertJsonPath('data.meta.current_page', 3)
            ->assertJsonPath('data.meta.from', 21)
            ->assertJsonPath('data.meta.to', 25);

        // Bidan dengan filter status pendek (12 item -> 2 halaman)
        Sanctum::actingAs($bidan);
        $this->getJson('/api/bidan/monitoring-balita?status=pendek&page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data.balita')
            ->assertJsonPath('data.meta.current_page', 2)
            ->assertJsonPath('data.meta.last_page', 2)
            ->assertJsonPath('data.meta.total', 12)
            ->assertJsonPath('data.meta.from', 11)
            ->assertJsonPath('data.meta.to', 12);
    }

    public function test_kms_endpoint_limits_history_cards_to_5_latest_while_keeping_full_growth_charts(): void
    {
        $kader = $this->makeUser('Kader Sari', 'kader-kms-lim@example.test', 'kader');
        $bidan = $this->makeUser('Bidan Dewi', 'bidan-kms-lim@example.test', 'bidan');
        $parentUser = $this->makeUser('Ibu Lina', 'lina-kms-lim@example.test', 'orang_tua');
        $parent = $this->makeOrangTua($parentUser, '3512015203900066');

        $birthDate = Carbon::today()->subMonths(24)->startOfDay();
        $balita = $this->makeBalita(
            $parent,
            'Arkan Pratama',
            '3512011205230066',
            $birthDate->toDateString(),
        );

        for ($month = 1; $month <= 24; $month++) {
            $pengukuran = $this->makeVerifiedPengukuran(
                $balita,
                $kader,
                $bidan,
                $birthDate->copy()->addMonths($month)->toDateString(),
                'pendek',
                -2.20,
            );
            $pengukuran->update([
                'tinggi_badan' => round(52.0 + ($month * 1.1), 1),
                'berat_badan' => round(4.0 + ($month * 0.23), 1),
            ]);
        }

        $imunisasi = JenisImunisasi::create(['nama_imunisasi' => 'DPT-HB-Hib', 'deskripsi' => 'Imunisasi dasar']);
        $vitamin = JenisVitamin::create(['nama_vitamin' => 'Vitamin A Merah', 'deskripsi' => 'Suplemen']);

        for ($i = 1; $i <= 4; $i++) {
            ImunisasiBalita::create([
                'balita_id' => $balita->id,
                'jenis_imunisasi_id' => $imunisasi->id,
                'kader_id' => $kader->id,
                'tanggal_pemberian' => $birthDate->copy()->addMonths($i * 2)->toDateString(),
                'status' => 'sudah_diberikan',
            ]);
            VitaminBalita::create([
                'balita_id' => $balita->id,
                'jenis_vitamin_id' => $vitamin->id,
                'kader_id' => $kader->id,
                'tanggal_pemberian' => $birthDate->copy()->addMonths(($i * 2) + 1)->toDateString(),
                'status' => 'sudah_diberikan',
            ]);
        }

        foreach ([
            [$kader, '/api/kader/balita/'.$balita->id.'/kms'],
            [$bidan, '/api/bidan/balita/'.$balita->id.'/kms'],
        ] as [$user, $endpoint]) {
            Sanctum::actingAs($user);

            $page1 = $this->getJson($endpoint)
                ->assertOk()
                ->assertJsonPath('success', true)
                // Halaman 1: maksimal 5 pengukuran terbaru + metadata paginasi
                ->assertJsonCount(5, 'data.pengukuran')
                ->assertJsonPath('data.pengukuran_total', 24)
                ->assertJsonPath('data.pengukuran_limit', 5)
                ->assertJsonPath('data.pengukuran_meta.current_page', 1)
                ->assertJsonPath('data.pengukuran_meta.last_page', 5)
                ->assertJsonPath('data.pengukuran_meta.per_page', 5)
                ->assertJsonPath('data.pengukuran_meta.total', 24)
                ->assertJsonPath('data.pengukuran_meta.from', 1)
                ->assertJsonPath('data.pengukuran_meta.to', 5)
                ->assertJsonPath('data.latest_pengukuran.usia_bulan', 24)
                ->assertJsonCount(5, 'data.riwayat_layanan')
                ->assertJsonPath('data.riwayat_layanan_total', 8)
                ->assertJsonPath('data.riwayat_layanan_limit', 5)
                ->assertJsonPath('data.riwayat_layanan_meta.current_page', 1)
                ->assertJsonPath('data.riwayat_layanan_meta.last_page', 2)
                ->assertJsonPath('data.riwayat_layanan_meta.from', 1)
                ->assertJsonPath('data.riwayat_layanan_meta.to', 5)
                // Grafik KMS tetap utuh memuat seluruh 24 pengukuran terverifikasi
                ->assertJsonCount(24, 'data.growth_charts.tb-u.points')
                ->assertJsonCount(24, 'data.growth_charts.bb-u.points')
                ->assertJsonCount(24, 'data.growth_charts.bb-tb.points');

            // Halaman terakhir (pengukuran_page=5 -> sisa 4 item, riwayat_layanan_page=2 -> sisa 3 item)
            // latest_pengukuran HARUS tetap usia 24 bulan (bukan item pertama halaman 5)
            $this->getJson($endpoint.'?pengukuran_page=5&riwayat_layanan_page=2')
                ->assertOk()
                ->assertJsonCount(4, 'data.pengukuran')
                ->assertJsonPath('data.pengukuran_meta.current_page', 5)
                ->assertJsonPath('data.pengukuran_meta.from', 21)
                ->assertJsonPath('data.pengukuran_meta.to', 24)
                ->assertJsonPath('data.latest_pengukuran.usia_bulan', 24)
                ->assertJsonCount(3, 'data.riwayat_layanan')
                ->assertJsonPath('data.riwayat_layanan_meta.current_page', 2)
                ->assertJsonPath('data.riwayat_layanan_meta.from', 6)
                ->assertJsonPath('data.riwayat_layanan_meta.to', 8);

            $this->assertNotSame(
                $page1->json('data.pengukuran.0.id'),
                $this->getJson($endpoint.'?pengukuran_page=2')->json('data.pengukuran.0.id'),
            );
        }
    }
}
