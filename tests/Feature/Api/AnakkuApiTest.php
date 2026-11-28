<?php

namespace Tests\Feature\Api;

use App\Models\Jadwal;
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
}
