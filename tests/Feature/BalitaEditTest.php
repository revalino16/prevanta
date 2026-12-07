<?php

namespace Tests\Feature;

use App\Models\Balita;
use App\Models\OrangTua;
use App\Models\Users;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BalitaEditTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $this->withoutVite();
        $this->createTestSchema();
    }

    public function test_halaman_edit_balita_menampilkan_tanggal_lahir_sebelumnya_dalam_format_ymd(): void
    {
        [$kader, , $balita] = $this->seedBalita();

        $response = $this->actingAs($kader)
            ->get(route('kader.balita.edit', $balita->id));

        $response->assertOk()
            ->assertSee('name="tanggal_lahir"', false)
            ->assertSee('value="2021-12-04"', false)
            ->assertSee('max="'.now()->toDateString().'"', false)
            ->assertDontSee('2021-12-04 00:00:00', false);
    }

    public function test_halaman_edit_balita_mengutamakan_old_input_tanggal_lahir_saat_validasi_gagal(): void
    {
        [$kader, $orangTua, $balita] = $this->seedBalita();

        $response = $this->actingAs($kader)
            ->from(route('kader.balita.edit', $balita->id))
            ->followingRedirects()
            ->put(route('kader.balita.update', $balita->id), [
                'orang_tua_id' => $orangTua->id,
                'nama' => 'Nama123Invalid',
                'nik' => $balita->nik,
                'tanggal_lahir' => '2022-05-15',
                'jenis_kelamin' => $balita->jenis_kelamin,
            ]);

        $response->assertOk()
            ->assertSee('value="2022-05-15"', false)
            ->assertDontSee('value="2021-12-04"', false);
    }

    public function test_update_balita_mempertahankan_tanggal_lahir_default_saat_field_lain_diubah(): void
    {
        [$kader, $orangTua, $balita] = $this->seedBalita();

        $this->actingAs($kader)
            ->put(route('kader.balita.update', $balita->id), [
                'orang_tua_id' => $orangTua->id,
                'nama' => 'Muhammad Rayyan Al Fatih Updated',
                'nik' => $balita->nik,
                'tanggal_lahir' => $balita->tanggal_lahir->toDateString(),
                'jenis_kelamin' => $balita->jenis_kelamin,
            ])
            ->assertRedirect(route('kader.monitoringbalita'));

        $balita->refresh();
        $this->assertSame('Muhammad Rayyan Al Fatih Updated', $balita->nama);
        $this->assertSame('2021-12-04', $balita->tanggal_lahir->toDateString());
    }

    /**
     * @return array{0: Users, 1: OrangTua, 2: Balita}
     */
    private function seedBalita(): array
    {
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

        $balita = Balita::create([
            'orang_tua_id' => $orangTua->id,
            'nama' => 'Muhammad Rayyan Al Fatih',
            'nik' => '3512011205210001',
            'tanggal_lahir' => '2021-12-04',
            'jenis_kelamin' => 'L',
        ]);

        return [$kader, $orangTua, $balita];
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
    }
}
