<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\OrangTua;
use App\Models\Users;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrangTuaAlamatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $this->withoutVite();
    }

    public function test_base_migrations_define_alamat_on_orang_tua_and_not_on_balita(): void
    {
        $createOrangTua = require database_path('migrations/2026_09_22_171035_create_orang_tua_table.php');
        $addFotoOrangTua = require database_path('migrations/2026_11_19_000001_add_foto_profil_to_orang_tua_table.php');

        Schema::dropAllTables();
        $createOrangTua->up();
        $addFotoOrangTua->up();

        $this->assertTrue(Schema::hasColumn('orang_tua', 'alamat'));
        $this->assertTrue(Schema::hasColumn('orang_tua', 'foto_profil'));

        try {
            DB::table('orang_tua')->insert([
                'users_id' => 1,
                'nik' => '3512015203900099',
                'hubungan_dengan_balita' => 'orangtua',
                'jenis_kelamin' => 'P',
                'alamat' => null,
            ]);
            $this->fail('Expected NOT NULL constraint failure on orang_tua.alamat.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        $createBalita = require database_path('migrations/2026_09_22_171035_create_balita_table.php');
        $addFotoBalita = require database_path('migrations/2026_11_23_171432_add_foto_profil_to_balita_table.php');

        Schema::dropAllTables();
        $createBalita->up();
        $addFotoBalita->up();

        $this->assertFalse(Schema::hasColumn('balita', 'alamat'));
        $this->assertTrue(Schema::hasColumn('balita', 'foto_profil'));
    }

    public function test_web_registration_requires_alamat_and_persists_it_on_orang_tua(): void
    {
        $this->createTestSchema();

        $this->get(route('registrasi'))
            ->assertOk()
            ->assertSee('name="alamat"', false);

        $this->from(route('registrasi'))
            ->post(route('registrasi.post'), [
                'name' => 'Siti Aminah',
                'nik' => '3512015203900001',
                'email' => 'siti@example.test',
                'no_hp' => '081234567001',
                'jenis_kelamin' => 'perempuan',
                'hubungan_dengan_balita' => 'orangtua',
                'alamat' => '',
                'password' => 'Password123',
                'password_confirmation' => 'Password123',
            ])
            ->assertRedirect(route('registrasi'))
            ->assertSessionHasErrors([
                'alamat' => 'Alamat lengkap wajib diisi.',
            ]);

        $this->post(route('registrasi.post'), [
            'name' => 'Siti Aminah',
            'nik' => '3512015203900001',
            'email' => 'siti@example.test',
            'no_hp' => '081234567001',
            'jenis_kelamin' => 'perempuan',
            'hubungan_dengan_balita' => 'orangtua',
            'alamat' => '  Jl. Melati No. 12, RT 02/RW 01, Desa Sukamaju  ',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('orang_tua', [
            'nik' => '3512015203900001',
            'alamat' => 'Jl. Melati No. 12, RT 02/RW 01, Desa Sukamaju',
        ]);
    }

    public function test_api_registration_requires_alamat_and_persists_it_on_orang_tua(): void
    {
        $this->createTestSchema();

        $this->postJson(route('api.register'), [
            'name' => 'Budi Santoso',
            'nik' => '3512011006880002',
            'email' => 'budi@example.test',
            'no_hp' => '081234567002',
            'jenis_kelamin' => 'L',
            'hubungan_dengan_balita' => 'orangtua',
            'alamat' => '',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['alamat']);

        $this->postJson(route('api.register'), [
            'name' => 'Budi Santoso',
            'nik' => '3512011006880002',
            'email' => 'budi@example.test',
            'no_hp' => '081234567002',
            'jenis_kelamin' => 'L',
            'hubungan_dengan_balita' => 'orangtua',
            'alamat' => 'Dusun Krajan, RT 01/RW 03, Desa Karangharjo',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.orang_tua.alamat', 'Dusun Krajan, RT 01/RW 03, Desa Karangharjo');
    }

    public function test_balita_alamat_automatically_follows_orang_tua_on_create_and_profile_update(): void
    {
        $this->createTestSchema();

        $kader = Users::create([
            'nama' => 'Kader Mawar',
            'email' => 'kader@example.test',
            'password' => Hash::make('Password123!'),
            'no_hp' => '081234567890',
            'role' => 'kader',
        ]);

        $parentUser = Users::create([
            'nama' => 'Siti Aminah',
            'email' => 'orangtua@example.test',
            'password' => Hash::make('Password123!'),
            'no_hp' => '081234567001',
            'role' => 'orang_tua',
        ]);

        $orangTua = OrangTua::create([
            'users_id' => $parentUser->id,
            'nik' => '3512015203900001',
            'hubungan_dengan_balita' => 'orangtua',
            'jenis_kelamin' => 'P',
            'alamat' => 'Jl. Melati No. 12, RT 02/RW 01, Desa Sukamaju',
        ]);

        $this->actingAs($kader)
            ->post(route('kader.balita.store'), [
                'orang_tua_id' => $orangTua->id,
                'nama' => 'Aisyah Humaira',
                'nik' => '3512015508250002',
                'tanggal_lahir' => '2025-08-10',
                'jenis_kelamin' => 'P',
            ])
            ->assertRedirect(route('kader.monitoringbalita'));

        $balita = Balita::with('orangTua')->where('nik', '3512015508250002')->firstOrFail();

        $this->assertSame('Jl. Melati No. 12, RT 02/RW 01, Desa Sukamaju', $balita->alamat);

        $this->actingAs($parentUser)
            ->put(route('orangtua.profil.update'), [
                'nama' => 'Siti Aminah',
                'nik' => '3512015203900001',
                'email' => 'orangtua@example.test',
                'no_hp' => '081234567001',
                'alamat' => 'Jl. Anggrek No. 99, RT 05/RW 04, Desa Rowo Indah',
            ])
            ->assertRedirect(route('orangtua.profil.edit'));

        $balita->refresh()->load('orangTua');
        $this->assertSame('Jl. Anggrek No. 99, RT 05/RW 04, Desa Rowo Indah', $balita->alamat);

        $this->actingAs($kader)
            ->get(route('kader.balita.tambah'))
            ->assertOk()
            ->assertDontSee('Alamat Domisili Balita')
            ->assertDontSee('name="alamat"', false);

        $this->actingAs($kader)
            ->get(route('kader.balita.edit', $balita->id))
            ->assertOk()
            ->assertSeeText('Jl. Anggrek No. 99, RT 05/RW 04, Desa Rowo Indah')
            ->assertDontSee('Alamat Domisili Balita')
            ->assertDontSee('name="alamat"', false);

        $this->actingAs($parentUser)
            ->get(route('orangtua.balita.kms', $balita))
            ->assertOk()
            ->assertSeeText('Jl. Anggrek No. 99, RT 05/RW 04, Desa Rowo Indah');
    }

    private function createTestSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 100);
            $table->string('email', 255)->unique();
            $table->string('password');
            $table->string('no_hp', 20);
            $table->string('role', 20);
        });

        Schema::create('orang_tua', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('users_id')->unique();
            $table->string('nik', 16)->unique();
            $table->string('hubungan_dengan_balita', 20);
            $table->string('jenis_kelamin', 10);
            $table->text('alamat');
            $table->string('foto_profil', 255)->nullable();
        });

        Schema::create('balita', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('orang_tua_id');
            $table->string('nama', 100);
            $table->string('nik', 16)->unique();
            $table->date('tanggal_lahir');
            $table->string('jenis_kelamin', 10);
            $table->string('foto_profil', 255)->nullable();
        });

        Schema::create('pengukuran', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('balita_id');
            $table->unsignedBigInteger('kader_id');
            $table->date('tanggal_pengukuran');
            $table->decimal('berat_badan', 5, 2);
            $table->decimal('tinggi_badan', 5, 2);
            $table->string('posisi_pengukuran', 20);
            $table->decimal('lingkar_kepala', 5, 2);
            $table->decimal('lingkar_lengan_atas', 5, 2);
            $table->decimal('z_score', 5, 2);
            $table->string('status_pertumbuhan', 50);
        });

        Schema::create('verifikasi', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('pengukuran_id')->unique();
            $table->unsignedBigInteger('bidan_id');
            $table->date('tanggal_verifikasi');
            $table->string('status', 20)->default('menunggu');
            $table->text('catatan_penyuluhan')->nullable();
            $table->string('tindak_lanjut', 20)->default('tidak_perlu');
        });

        Schema::create('jenis_imunisasi', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_imunisasi', 100);
            $table->text('deskripsi');
        });

        Schema::create('imunisasi_balita', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('balita_id');
            $table->unsignedBigInteger('jenis_imunisasi_id');
            $table->unsignedBigInteger('kader_id');
            $table->date('tanggal_pemberian');
            $table->string('status', 30)->nullable();
        });

        Schema::create('jenis_vitamin', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_vitamin', 100);
            $table->text('deskripsi');
        });

        Schema::create('vitamin_balita', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('balita_id');
            $table->unsignedBigInteger('jenis_vitamin_id');
            $table->unsignedBigInteger('kader_id');
            $table->date('tanggal_pemberian');
            $table->string('status', 30)->nullable();
        });
    }
}
