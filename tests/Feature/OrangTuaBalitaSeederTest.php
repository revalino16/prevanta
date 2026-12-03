<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\OrangTua;
use App\Models\Users;
use Database\Seeders\OrangTuaBalitaSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrangTuaBalitaSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $this->createTestSchema();
    }

    /**
     * Pastikan seeder berhasil dijalankan dan data akun orang tua beserta balita terbuat.
     */
    public function test_seeder_creates_dummy_parents_and_children(): void
    {
        $this->seed(OrangTuaBalitaSeeder::class);

        $defaultParent = Users::where('email', 'orangtua@gmail.com')->first();
        $this->assertNotNull($defaultParent);
        $this->assertSame('Siti Aminah', $defaultParent->nama);
        $this->assertEquals('orang_tua', $defaultParent->role);
        $this->assertTrue(Hash::check('password123', $defaultParent->password));

        $parents = Users::where('role', 'orang_tua')->get();
        $this->assertCount(3, $parents);

        foreach ($parents as $parent) {
            $this->assertMatchesRegularExpression('/^[a-zA-Z]+(?:\s[a-zA-Z]+)*$/', $parent->nama);
            $this->assertGreaterThanOrEqual(2, strlen($parent->nama));
            $this->assertLessThanOrEqual(60, strlen($parent->nama));
        }

        $orangTua = OrangTua::where('users_id', $defaultParent->id)->first();
        $this->assertNotNull($orangTua);
        $this->assertEquals('3512015203900001', $orangTua->nik);
        $this->assertNotEmpty($orangTua->alamat);

        $balitaList = Balita::where('orang_tua_id', $orangTua->id)->get();
        $this->assertCount(3, $balitaList);

        $firstBalita = $balitaList->firstWhere('nik', '3512011205210001');
        $this->assertNotNull($firstBalita);
        $this->assertSame($orangTua->alamat, $firstBalita->alamat);
        $this->assertGreaterThanOrEqual(1, $firstBalita->pengukuran()->count());

        $unverifiedBalita = $balitaList->firstWhere('nik', '3512010809260003');
        $this->assertNotNull($unverifiedBalita);
        $this->assertSame(1, $unverifiedBalita->pengukuran()->count());
        $this->assertSame(0, $unverifiedBalita->pengukuran()->whereHas('verifikasi', fn ($q) => $q->where('status', 'terverifikasi'))->count());

        $secondParent = Users::where('email', 'budi.santoso@gmail.com')->first();
        $this->assertNotNull($secondParent);
        $this->assertCount(2, $secondParent->orangTua->balita);

        $thirdParent = Users::where('email', 'ratna.sari@gmail.com')->first();
        $this->assertNotNull($thirdParent);
        $this->assertCount(2, $thirdParent->orangTua->balita);

        $this->assertSame(7, Balita::count());

        $expectedVerifiedStatuses = [
            '3512011205210001' => 'normal',
            '3512015508240002' => 'pendek',
            '3512011409240004' => 'sangat pendek',
            '3512015006260005' => 'normal',
            '3512016212220006' => 'pendek',
            '3512012003260007' => 'sangat pendek',
        ];

        foreach ($expectedVerifiedStatuses as $nik => $expectedStatus) {
            $child = Balita::where('nik', $nik)->first();
            $this->assertNotNull($child);
            $latestVerified = $child->pengukuran()
                ->whereHas('verifikasi', fn ($q) => $q->where('status', 'terverifikasi'))
                ->latest('tanggal_pengukuran')
                ->first();
            $this->assertNotNull($latestVerified, "Expected verified measurement for NIK {$nik}");
            $this->assertSame($expectedStatus, $latestVerified->status_pertumbuhan, "Unexpected status for NIK {$nik}");
        }
    }

    /**
     * Pastikan seeder bersifat idempoten (dapat dijalankan berulang tanpa error duplikasi).
     */
    public function test_seeder_is_idempotent(): void
    {
        $obsoleteUser = Users::create([
            'nama' => 'Hendra Wijaya',
            'email' => 'hendra.wali@gmail.com',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567004',
            'role' => 'orang_tua',
        ]);
        $obsoleteOrtu = OrangTua::create([
            'users_id' => $obsoleteUser->id,
            'nik' => '3512011504820004',
            'hubungan_dengan_balita' => 'wali',
            'jenis_kelamin' => 'L',
            'alamat' => 'Jl. Diponegoro No. 8, Desa Ajung',
        ]);
        Balita::create([
            'orang_tua_id' => $obsoleteOrtu->id,
            'nama' => 'Zahra Farhana',
            'nik' => '3512014512230005',
            'tanggal_lahir' => '2024-01-01',
            'jenis_kelamin' => 'P',
        ]);

        $this->seed(OrangTuaBalitaSeeder::class);
        $this->seed(OrangTuaBalitaSeeder::class);

        $count = Users::where('email', 'orangtua@gmail.com')->count();
        $this->assertEquals(1, $count);
        $this->assertSame(3, Users::where('role', 'orang_tua')->count());
        $this->assertSame(3, OrangTua::count());
        $this->assertSame(7, Balita::count());
        $this->assertDatabaseMissing('users', ['email' => 'hendra.wali@gmail.com']);
    }

    private function createTestSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('no_hp')->nullable();
            $table->string('role');
        });

        Schema::create('orang_tua', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('users_id');
            $table->string('nik')->unique();
            $table->string('hubungan_dengan_balita')->nullable();
            $table->string('jenis_kelamin')->nullable();
            $table->text('alamat');
        });

        Schema::create('balita', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('orang_tua_id');
            $table->string('nama');
            $table->string('nik')->unique();
            $table->date('tanggal_lahir');
            $table->string('jenis_kelamin');
        });

        Schema::create('pengukuran', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('balita_id');
            $table->unsignedBigInteger('kader_id');
            $table->date('tanggal_pengukuran');
            $table->decimal('berat_badan', 5, 2)->nullable();
            $table->decimal('tinggi_badan', 5, 2)->nullable();
            $table->string('posisi_pengukuran')->nullable();
            $table->decimal('lingkar_kepala', 5, 2)->nullable();
            $table->decimal('lingkar_lengan_atas', 5, 2)->nullable();
            $table->decimal('z_score', 5, 2)->nullable();
            $table->string('status_pertumbuhan')->nullable();
            $table->string('foto_pertumbuhan')->nullable();
        });

        Schema::create('verifikasi', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pengukuran_id');
            $table->unsignedBigInteger('bidan_id');
            $table->date('tanggal_verifikasi')->nullable();
            $table->string('status')->default('menunggu');
            $table->text('catatan_penyuluhan')->nullable();
            $table->string('tindak_lanjut')->default('tidak_perlu');
        });

        Schema::create('jenis_imunisasi', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_imunisasi');
            $table->text('deskripsi')->nullable();
        });

        Schema::create('imunisasi_balita', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('balita_id');
            $table->unsignedBigInteger('jenis_imunisasi_id');
            $table->unsignedBigInteger('kader_id');
            $table->date('tanggal_pemberian');
            $table->string('status')->nullable();
        });

        Schema::create('jenis_vitamin', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_vitamin');
            $table->text('deskripsi')->nullable();
        });

        Schema::create('vitamin_balita', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('balita_id');
            $table->unsignedBigInteger('jenis_vitamin_id');
            $table->unsignedBigInteger('kader_id');
            $table->date('tanggal_pemberian');
            $table->string('status')->nullable();
        });

        Schema::create('jadwal', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('users_id');
            $table->string('jenis_kegiatan');
            $table->date('tanggal');
            $table->time('waktu_mulai')->nullable();
            $table->time('waktu_selesai')->nullable();
            $table->string('lokasi')->nullable();
            $table->text('keterangan')->nullable();
            $table->softDeletes();
        });
    }
}
