<?php

namespace Tests\Feature;

use App\Models\Jadwal;
use App\Models\Users;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SchemaConstraintsAndDefaultsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $this->withoutVite();
        $this->createPreMigrationSchema();
    }

    public function test_migration_enforces_not_null_constraints_cleans_edukasi_and_sets_jadwal_default(): void
    {
        $kaderId = DB::table('users')->insertGetId([
            'nama' => 'Kader Tanpa HP',
            'email' => 'kader-null@prevanta.id',
            'password' => Hash::make('password123'),
            'no_hp' => null,
            'role' => 'kader',
        ]);

        $bidanId = DB::table('users')->insertGetId([
            'nama' => 'Bidan Utama',
            'email' => 'bidan@prevanta.id',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567891',
            'role' => 'bidan',
        ]);

        $seederEdukasiId = DB::table('edukasi')->insertGetId([
            'users_id' => $kaderId,
            'judul' => 'Pentingnya Imunisasi untuk Anak',
            'konten' => 'Konten seeder valid.',
            'gambar' => 'https://images.unsplash.com/photo-1584515979956-d9f6e5d09982?auto=format&fit=crop&w=800&q=80',
            'kategori' => 'Imunisasi & Pencegahan',
        ]);

        $nullEdukasiId = DB::table('edukasi')->insertGetId([
            'users_id' => $kaderId,
            'judul' => 'Edukasi Tanpa Gambar',
            'konten' => 'Harus terhapus saat migrasi.',
            'gambar' => null,
            'kategori' => 'Gizi & MP-ASI',
        ]);

        $blankEdukasiId = DB::table('edukasi')->insertGetId([
            'users_id' => $kaderId,
            'judul' => 'Edukasi Gambar Kosong',
            'konten' => 'Harus terhapus saat migrasi.',
            'gambar' => '   ',
            'kategori' => 'Gizi & MP-ASI',
        ]);

        $imunisasiId = DB::table('jenis_imunisasi')->insertGetId([
            'nama_imunisasi' => 'BCG',
            'deskripsi' => null,
        ]);

        $vitaminId = DB::table('jenis_vitamin')->insertGetId([
            'nama_vitamin' => 'Vitamin A Biru',
            'deskripsi' => null,
        ]);

        $pengukuranId = DB::table('pengukuran')->insertGetId([
            'balita_id' => 1,
            'kader_id' => $kaderId,
            'tanggal_pengukuran' => '2026-11-15',
            'berat_badan' => 9.50,
            'tinggi_badan' => 76.20,
            'posisi_pengukuran' => 'terlentang',
            'lingkar_kepala' => null,
            'lingkar_lengan_atas' => null,
            'z_score' => null,
            'status_pertumbuhan' => 'normal',
        ]);

        $verifikasiId = DB::table('verifikasi')->insertGetId([
            'pengukuran_id' => $pengukuranId,
            'bidan_id' => $bidanId,
            'tanggal_verifikasi' => null,
            'status' => 'menunggu',
            'tindak_lanjut' => 'tidak_perlu',
        ]);

        $migration = require database_path('migrations/2026_12_01_181656_update_column_constraints_and_defaults.php');
        $migration->up();

        $this->assertDatabaseHas('edukasi', ['id' => $seederEdukasiId]);
        $this->assertDatabaseMissing('edukasi', ['id' => $nullEdukasiId]);
        $this->assertDatabaseMissing('edukasi', ['id' => $blankEdukasiId]);

        $this->assertDatabaseHas('jenis_imunisasi', ['id' => $imunisasiId, 'deskripsi' => '-']);
        $this->assertDatabaseHas('jenis_vitamin', ['id' => $vitaminId, 'deskripsi' => '-']);
        $this->assertDatabaseHas('users', ['id' => $kaderId, 'no_hp' => '-']);
        $this->assertDatabaseHas('verifikasi', ['id' => $verifikasiId, 'tanggal_verifikasi' => '2026-11-15']);
        $this->assertDatabaseHas('pengukuran', [
            'id' => $pengukuranId,
            'lingkar_kepala' => 0,
            'lingkar_lengan_atas' => 0,
            'z_score' => 0,
        ]);

        $defaultJadwalId = DB::table('jadwal')->insertGetId([
            'users_id' => $kaderId,
            'jenis_kegiatan' => 'Posyandu Rutin',
            'tanggal' => '2026-12-10',
        ]);

        $this->assertDatabaseHas('jadwal', [
            'id' => $defaultJadwalId,
            'lokasi' => Jadwal::DEFAULT_LOKASI,
        ]);

        $nullLokasiJadwalId = DB::table('jadwal')->insertGetId([
            'users_id' => $kaderId,
            'jenis_kegiatan' => 'Posyandu Keliling',
            'tanggal' => '2026-12-12',
            'lokasi' => null,
        ]);

        $this->assertDatabaseHas('jadwal', [
            'id' => $nullLokasiJadwalId,
            'lokasi' => null,
        ]);

        $this->assertInsertFails('edukasi', [
            'users_id' => $kaderId,
            'judul' => 'Gagal Tanpa Gambar',
            'konten' => 'Konten',
            'gambar' => null,
            'kategori' => 'Gizi & MP-ASI',
        ]);

        $this->assertInsertFails('jenis_imunisasi', [
            'nama_imunisasi' => 'Polio',
            'deskripsi' => null,
        ]);

        $this->assertInsertFails('jenis_vitamin', [
            'nama_vitamin' => 'Vitamin A Merah',
            'deskripsi' => null,
        ]);

        $this->assertInsertFails('pengukuran', [
            'balita_id' => 1,
            'kader_id' => $kaderId,
            'tanggal_pengukuran' => '2026-11-20',
            'berat_badan' => 9.80,
            'tinggi_badan' => 77.00,
            'posisi_pengukuran' => 'terlentang',
            'lingkar_kepala' => null,
            'lingkar_lengan_atas' => 14.00,
            'z_score' => 0.10,
            'status_pertumbuhan' => 'normal',
        ]);

        $this->assertInsertFails('pengukuran', [
            'balita_id' => 1,
            'kader_id' => $kaderId,
            'tanggal_pengukuran' => '2026-11-21',
            'berat_badan' => 9.80,
            'tinggi_badan' => 77.00,
            'posisi_pengukuran' => 'terlentang',
            'lingkar_kepala' => 45.00,
            'lingkar_lengan_atas' => null,
            'z_score' => 0.10,
            'status_pertumbuhan' => 'normal',
        ]);

        $this->assertInsertFails('pengukuran', [
            'balita_id' => 1,
            'kader_id' => $kaderId,
            'tanggal_pengukuran' => '2026-11-22',
            'berat_badan' => 9.80,
            'tinggi_badan' => 77.00,
            'posisi_pengukuran' => 'terlentang',
            'lingkar_kepala' => 45.00,
            'lingkar_lengan_atas' => 14.00,
            'z_score' => null,
            'status_pertumbuhan' => 'normal',
        ]);

        $this->assertInsertFails('users', [
            'nama' => 'User Tanpa HP',
            'email' => 'tanpa-hp@prevanta.id',
            'password' => Hash::make('password123'),
            'no_hp' => null,
            'role' => 'orang_tua',
        ]);

        $this->assertInsertFails('verifikasi', [
            'pengukuran_id' => $pengukuranId + 1,
            'bidan_id' => $bidanId,
            'tanggal_verifikasi' => null,
            'status' => 'menunggu',
            'tindak_lanjut' => 'tidak_perlu',
        ]);

        $migration->down();

        $rolledBackJadwalId = DB::table('jadwal')->insertGetId([
            'users_id' => $kaderId,
            'jenis_kegiatan' => 'Posyandu Rollback',
            'tanggal' => '2026-12-15',
        ]);

        $this->assertDatabaseHas('jadwal', [
            'id' => $rolledBackJadwalId,
            'lokasi' => null,
        ]);
    }

    public function test_web_and_api_edukasi_store_require_gambar(): void
    {
        $migration = require database_path('migrations/2026_12_01_181656_update_column_constraints_and_defaults.php');
        $migration->up();

        $kader = Users::create([
            'nama' => 'Kader Mawar',
            'email' => 'kader-edukasi@prevanta.id',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567890',
            'role' => 'kader',
        ]);

        $webResponse = $this->actingAs($kader)
            ->from(route('kader.edukasi.create'))
            ->post(route('kader.edukasi.store'), [
                'judul' => 'Panduan Gizi Seimbang Balita',
                'kategori' => 'Gizi & MP-ASI',
                'konten' => 'Isi materi edukasi gizi seimbang untuk balita.',
            ]);

        $webResponse
            ->assertRedirect(route('kader.edukasi.create'))
            ->assertSessionHasErrors('gambar');

        Sanctum::actingAs($kader);

        $apiResponse = $this->postJson(route('api.kader.edukasi.store'), [
            'judul' => 'Panduan Gizi Seimbang Balita',
            'kategori' => 'Gizi & MP-ASI',
            'konten' => 'Isi materi edukasi gizi seimbang untuk balita.',
        ]);

        $apiResponse
            ->assertStatus(422)
            ->assertJsonValidationErrors(['gambar']);
    }

    public function test_web_and_api_jadwal_store_default_empty_lokasi_to_posyandu_jambu_77(): void
    {
        $migration = require database_path('migrations/2026_12_01_181656_update_column_constraints_and_defaults.php');
        $migration->up();

        $kader = Users::create([
            'nama' => 'Kader Jadwal',
            'email' => 'kader-jadwal@prevanta.id',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567890',
            'role' => 'kader',
        ]);

        $tomorrow = now('Asia/Jakarta')->addDays(2)->toDateString();

        $webResponse = $this->actingAs($kader)
            ->post(route('kader.jadwal.store'), [
                'jenis_kegiatan' => 'Penimbangan Rutin Web',
                'tanggal' => $tomorrow,
                'waktu_mulai' => '08:00',
                'waktu_selesai' => '11:30',
                'lokasi' => '',
            ]);

        $webResponse->assertRedirect(route('kader.jadwal'));

        $this->assertDatabaseHas('jadwal', [
            'jenis_kegiatan' => 'Penimbangan Rutin Web',
            'lokasi' => Jadwal::DEFAULT_LOKASI,
        ]);

        Sanctum::actingAs($kader);

        $apiResponse = $this->postJson(route('api.kader.jadwal.store'), [
            'jenis_kegiatan' => 'Penimbangan Rutin Api',
            'tanggal' => $tomorrow,
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '11:30',
        ]);

        $apiResponse
            ->assertStatus(201)
            ->assertJsonPath('data.lokasi', Jadwal::DEFAULT_LOKASI);

        $this->assertDatabaseHas('jadwal', [
            'jenis_kegiatan' => 'Penimbangan Rutin Api',
            'lokasi' => Jadwal::DEFAULT_LOKASI,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertInsertFails(string $table, array $payload): void
    {
        try {
            DB::table($table)->insert($payload);
            $this->fail("Expected NOT NULL constraint failure when inserting into {$table}.");
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }

    private function createPreMigrationSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 100);
            $table->string('email', 255)->unique();
            $table->string('password');
            $table->string('no_hp', 20)->nullable();
            $table->string('role', 20);
        });

        Schema::create('edukasi', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('users_id');
            $table->string('judul', 200);
            $table->text('konten');
            $table->string('gambar', 255)->nullable();
            $table->string('kategori', 100);
            $table->timestamps();
        });

        Schema::create('jadwal', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('users_id');
            $table->string('jenis_kegiatan', 100);
            $table->date('tanggal');
            $table->time('waktu_mulai')->nullable()->default('08:00:00');
            $table->time('waktu_selesai')->nullable()->default('11:30:00');
            $table->string('lokasi', 255)->nullable();
            $table->text('keterangan')->nullable();
            $table->softDeletes();
        });

        Schema::create('user_device_tokens', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('users_id');
            $table->string('fcm_token');
            $table->string('platform', 20)->default('android');
            $table->boolean('is_active')->default(true);
            $table->boolean('notif_jadwal')->default(true);
            $table->string('preferred_sound', 50)->default('default');
            $table->timestamps();
        });

        Schema::create('jadwal_notification_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('jadwal_id');
            $table->string('event_type', 50);
            $table->date('scheduled_for_date');
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('jenis_imunisasi', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_imunisasi', 100);
            $table->text('deskripsi')->nullable();
        });

        Schema::create('jenis_vitamin', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_vitamin', 100);
            $table->text('deskripsi')->nullable();
        });

        Schema::create('pengukuran', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('balita_id');
            $table->unsignedBigInteger('kader_id');
            $table->date('tanggal_pengukuran');
            $table->decimal('berat_badan', 5, 2);
            $table->decimal('tinggi_badan', 5, 2);
            $table->string('posisi_pengukuran', 20);
            $table->decimal('lingkar_kepala', 5, 2)->nullable();
            $table->decimal('lingkar_lengan_atas', 5, 2)->nullable();
            $table->decimal('z_score', 5, 2)->nullable();
            $table->string('status_pertumbuhan', 50);
        });

        Schema::create('verifikasi', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pengukuran_id')->unique();
            $table->unsignedBigInteger('bidan_id');
            $table->date('tanggal_verifikasi')->nullable();
            $table->string('status', 20)->default('menunggu');
            $table->text('catatan_penyuluhan')->nullable();
            $table->string('tindak_lanjut', 20)->default('tidak_perlu');
        });
    }
}
