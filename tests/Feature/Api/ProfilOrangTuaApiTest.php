<?php

namespace Tests\Feature\Api;

use App\Models\OrangTua;
use App\Models\Users;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProfilOrangTuaApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $this->createTestSchema();
    }

    public function test_unauthenticated_request_returns_401_json(): void
    {
        $this->getJson('/api/ortu/profil')
            ->assertUnauthorized();

        $this->postJson('/api/ortu/profil', [])
            ->assertUnauthorized();
    }

    #[TestWith(['kader'])]
    #[TestWith(['bidan'])]
    public function test_non_orang_tua_role_returns_403_json(string $role): void
    {
        $user = Users::create([
            'nama' => 'Petugas Posyandu',
            'email' => $role.'@example.test',
            'password' => Hash::make('password123'),
            'no_hp' => '081234567890',
            'role' => $role,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/ortu/profil')
            ->assertForbidden()
            ->assertJsonPath('success', false);

        $this->postJson('/api/ortu/profil', [
            'nama' => 'Diubah Paksa',
            'nik' => '3512015203900099',
            'email' => 'diubah@example.test',
            'no_hp' => '081234567899',
            'alamat' => 'Jl. Melati No. 12, Desa Sukamaju',
        ])
            ->assertForbidden()
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('users', [
            'id' => $user->getKey(),
            'nama' => 'Petugas Posyandu',
            'email' => $role.'@example.test',
        ]);
    }

    public function test_orang_tua_can_fetch_profile_via_ortu_and_orangtua_endpoints(): void
    {
        [$user, $orangTua] = $this->createOrangTuaAccount([
            'foto_profil' => 'profil-orangtua/avatar.jpg',
        ]);

        Sanctum::actingAs($user);

        foreach (['/api/ortu/profil', '/api/orangtua/profil'] as $endpoint) {
            $response = $this->getJson($endpoint);

            $response
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.user.id', $user->getKey())
                ->assertJsonPath('data.user.nama', 'Siti Aminah')
                ->assertJsonPath('data.user.email', 'orangtua@example.test')
                ->assertJsonPath('data.user.no_hp', '081234567001')
                ->assertJsonPath('data.user.role', 'orang_tua')
                ->assertJsonPath('data.user.orang_tua.nik', $orangTua->nik)
                ->assertJsonPath('data.user.orang_tua.hubungan_dengan_balita', 'orangtua')
                ->assertJsonPath('data.user.orang_tua.jenis_kelamin', 'P')
                ->assertJsonPath('data.user.orang_tua.alamat', $orangTua->alamat)
                ->assertJsonPath('data.user.orang_tua.foto_profil', 'profil-orangtua/avatar.jpg');

            $fotoProfilUrl = $response->json('data.user.orang_tua.foto_profil_url');
            $this->assertIsString($fotoProfilUrl);
            $this->assertStringContainsString('/api/media/profil-orangtua/avatar.jpg', $fotoProfilUrl);
        }
    }

    public function test_orang_tua_can_update_profile_and_upload_new_photo_without_changing_password(): void
    {
        Storage::fake('public');
        [$user, $orangTua] = $this->createOrangTuaAccount([
            'foto_profil' => 'profil-orangtua/foto-lama.jpg',
        ]);
        Storage::disk('public')->put('profil-orangtua/foto-lama.jpg', 'old-image-content');

        Sanctum::actingAs($user);

        $response = $this->post('/api/ortu/profil', [
            'nama' => '  Siti   Aminah  ',
            'nik' => '3512015203900009',
            'email' => 'SITI.BARU@EXAMPLE.TEST',
            'no_hp' => '081298765432',
            'alamat' => '  Jl. Kenanga Baru No. 88, RT 04/RW 02, Desa Rowo Indah  ',
            'foto_profil' => $this->fakeImageUpload('profil-baru.png'),
            'hapus_foto' => '0',
            'current_password' => '',
            'password' => '',
            'password_confirmation' => '',
        ], ['Accept' => 'application/json']);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Profil orang tua berhasil diperbarui.')
            ->assertJsonPath('data.user.nama', 'Siti Aminah')
            ->assertJsonPath('data.user.email', 'siti.baru@example.test')
            ->assertJsonPath('data.user.no_hp', '081298765432')
            ->assertJsonPath('data.user.orang_tua.nik', '3512015203900009')
            ->assertJsonPath('data.user.orang_tua.alamat', 'Jl. Kenanga Baru No. 88, RT 04/RW 02, Desa Rowo Indah');

        $user->refresh();
        $orangTua->refresh();

        $this->assertSame('Siti Aminah', $user->nama);
        $this->assertSame('siti.baru@example.test', $user->email);
        $this->assertSame('081298765432', $user->no_hp);
        $this->assertTrue(Hash::check('SandiLama123!', $user->password));

        $this->assertIsString($orangTua->foto_profil);
        $this->assertStringStartsWith('profil-orangtua/', $orangTua->foto_profil);
        $this->assertStringContainsString(
            '/api/media/profil-orangtua/'.basename($orangTua->foto_profil),
            (string) $response->json('data.user.orang_tua.foto_profil_url')
        );

        Storage::disk('public')->assertExists($orangTua->foto_profil);
        Storage::disk('public')->assertMissing('profil-orangtua/foto-lama.jpg');
    }

    public function test_orang_tua_can_update_password_when_provided(): void
    {
        [$user, $orangTua] = $this->createOrangTuaAccount();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/orangtua/profil', [
            'nama' => $user->nama,
            'nik' => $orangTua->nik,
            'email' => $user->email,
            'no_hp' => $user->no_hp,
            'alamat' => $orangTua->alamat,
            'current_password' => 'SandiLama123!',
            'password' => 'SandiBaru2026',
            'password_confirmation' => 'SandiBaru2026',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Profil orang tua berhasil diperbarui.');

        $user->refresh();
        $this->assertTrue(Hash::check('SandiBaru2026', $user->password));
    }

    public function test_orang_tua_can_remove_existing_photo_via_hapus_foto_flag(): void
    {
        Storage::fake('public');
        [$user, $orangTua] = $this->createOrangTuaAccount([
            'foto_profil' => 'profil-orangtua/foto-lama.png',
        ]);
        Storage::disk('public')->put('profil-orangtua/foto-lama.png', 'old-image-content');

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/ortu/profil', [
            'nama' => $user->nama,
            'nik' => $orangTua->nik,
            'email' => $user->email,
            'no_hp' => $user->no_hp,
            'alamat' => $orangTua->alamat,
            'hapus_foto' => '1',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.orang_tua.foto_profil', null)
            ->assertJsonPath('data.user.orang_tua.foto_profil_url', null);

        $orangTua->refresh();
        $this->assertNull($orangTua->foto_profil);
        Storage::disk('public')->assertMissing('profil-orangtua/foto-lama.png');
    }

    public function test_validation_errors_return_422_json_with_indonesian_messages(): void
    {
        [$user] = $this->createOrangTuaAccount();
        $this->createOrangTuaAccount([
            'nama' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'nik' => '3512015203900088',
        ]);

        Sanctum::actingAs($user);

        $response = $this->post('/api/ortu/profil', [
            'nama' => 'Nama123!',
            'nik' => '3512015203900088',
            'email' => 'budi@example.test',
            'no_hp' => '0812',
            'alamat' => 'Jl.',
            'foto_profil' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            'current_password' => 'SandiLama123!',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
        ], ['Accept' => 'application/json']);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nama' => 'Nama lengkap hanya boleh berisi huruf dan spasi.',
                'nik' => 'NIK sudah terdaftar pada akun orang tua lain.',
                'email' => 'Email sudah digunakan oleh akun lain.',
                'no_hp' => 'No. HP / WhatsApp harus terdiri dari 8 sampai 13 digit angka.',
                'alamat' => 'Alamat lengkap minimal 5 karakter.',
                'foto_profil' => 'Foto profil harus berupa berkas gambar.',
                'password' => 'Kata sandi baru minimal 8 karakter.',
            ]);
    }

    public function test_oversized_photo_and_unconfirmed_password_return_422_json(): void
    {
        [$user, $orangTua] = $this->createOrangTuaAccount();
        Sanctum::actingAs($user);

        $response = $this->post('/api/ortu/profil', [
            'nama' => $user->nama,
            'nik' => '12345',
            'email' => 'format-salah',
            'no_hp' => $user->no_hp,
            'alamat' => $orangTua->alamat,
            'foto_profil' => $this->fakeImageUpload('besar.png', 2500 * 1024),
            'current_password' => 'SandiLama123!',
            'password' => 'Minimal8Karakter',
            'password_confirmation' => 'TidakCocok',
        ], ['Accept' => 'application/json']);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nik' => 'NIK harus tepat 16 digit angka.',
                'email' => 'Format email tidak valid.',
                'foto_profil' => 'Ukuran foto profil maksimal 2 MB.',
                'password' => 'Konfirmasi kata sandi baru tidak cocok.',
            ]);

        $orangTua->refresh();
        $this->assertSame('3512015203900001', $orangTua->nik);
    }

    public function test_api_enforces_current_password_and_character_length_bounds(): void
    {
        [$user, $orangTua] = $this->createOrangTuaAccount();
        Sanctum::actingAs($user);

        // Wrong current_password + nama with symbols + password > 64 chars
        $tooLongPassword = str_repeat('z', 65);
        $this->postJson('/api/ortu/profil', [
            'nama' => 'Siti Aminah, S.Pd.',
            'nik' => $orangTua->nik,
            'email' => $user->email,
            'no_hp' => $user->no_hp,
            'alamat' => $orangTua->alamat,
            'current_password' => 'SalahBanget',
            'password' => $tooLongPassword,
            'password_confirmation' => $tooLongPassword,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nama' => 'Nama lengkap hanya boleh berisi huruf dan spasi.',
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
                'password' => 'Kata sandi baru maksimal 64 karakter.',
                'password_confirmation' => 'Konfirmasi kata sandi baru maksimal 64 karakter.',
            ]);

        // Missing current_password when changing password + nama > 60 chars
        $this->postJson('/api/ortu/profil', [
            'nama' => str_repeat('a', 61),
            'nik' => $orangTua->nik,
            'email' => $user->email,
            'no_hp' => $user->no_hp,
            'alamat' => $orangTua->alamat,
            'password' => 'SandiBaru2026',
            'password_confirmation' => 'SandiBaru2026',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nama' => 'Nama lengkap maksimal 60 karakter.',
                'current_password' => 'Kata sandi saat ini wajib diisi jika ingin mengubah kata sandi.',
            ]);

        $user->refresh();
        $this->assertTrue(Hash::check('SandiLama123!', $user->password));
    }

    public function test_read_only_and_privileged_fields_cannot_be_overwritten_via_api(): void
    {
        [$user, $orangTua] = $this->createOrangTuaAccount();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/ortu/profil', [
            'nama' => 'Siti Aminah',
            'nik' => '3512015203900001',
            'email' => 'orangtua@example.test',
            'no_hp' => '081234567001',
            'alamat' => 'Jl. Melati No. 12, RT 02/RW 01, Desa Sukamaju',
            'role' => 'kader',
            'users_id' => 9999,
            'hubungan_dengan_balita' => 'wali',
            'jenis_kelamin' => 'L',
        ]);

        $response->assertOk();

        $user->refresh();
        $orangTua->refresh();

        $this->assertSame('orang_tua', $user->role);
        $this->assertSame($user->getKey(), $orangTua->users_id);
        $this->assertSame('orangtua', $orangTua->hubungan_dengan_balita);
        $this->assertSame('P', $orangTua->jenis_kelamin);
    }

    public function test_public_media_endpoint_serves_profile_photo_with_cors_header_and_404_when_missing(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profil-orangtua/avatar.png', 'fake-image-binary');

        // Akses tanpa autentikasi maupun signed URL harus ditolak (403)
        $this->get('/api/media/profil-orangtua/avatar.png')
            ->assertForbidden();

        // Akses dengan signed URL valid harus tetap menyajikan gambar beserta header CORS
        $signedAvatarUrl = URL::temporarySignedRoute(
            'api.media.profil-orangtua',
            now()->addMinutes(30),
            ['filename' => 'avatar.png'],
        );

        $this->withHeaders(['Origin' => 'http://localhost:50000'])
            ->get($signedAvatarUrl)
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*');

        // Signed URL untuk berkas yang tidak ada tetap mengembalikan 404
        $signedMissingUrl = URL::temporarySignedRoute(
            'api.media.profil-orangtua',
            now()->addMinutes(30),
            ['filename' => 'tidak-ada.png'],
        );

        $this->get($signedMissingUrl)
            ->assertNotFound();
    }

    private function fakeImageUpload(string $filename = 'profil-baru.png', int $extraBytes = 0): UploadedFile
    {
        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
            true
        );

        $content = ($pngBinary !== false ? $pngBinary : '')
            .($extraBytes > 0 ? str_repeat("\0", $extraBytes) : '');

        return UploadedFile::fake()->createWithContent($filename, $content);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: Users, 1: OrangTua}
     */
    private function createOrangTuaAccount(array $overrides = []): array
    {
        $user = Users::create([
            'nama' => $overrides['nama'] ?? 'Siti Aminah',
            'email' => $overrides['email'] ?? 'orangtua@example.test',
            'password' => Hash::make('SandiLama123!'),
            'no_hp' => $overrides['no_hp'] ?? '081234567001',
            'role' => 'orang_tua',
        ]);

        $orangTua = OrangTua::create([
            'users_id' => $user->getKey(),
            'nik' => $overrides['nik'] ?? '3512015203900001',
            'hubungan_dengan_balita' => $overrides['hubungan_dengan_balita'] ?? 'orangtua',
            'jenis_kelamin' => $overrides['jenis_kelamin'] ?? 'P',
            'alamat' => $overrides['alamat'] ?? 'Jl. Melati No. 12, RT 02/RW 01, Desa Sukamaju',
            'foto_profil' => $overrides['foto_profil'] ?? null,
        ]);

        return [$user, $orangTua];
    }

    private function createTestSchema(): void
    {
        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 100);
            $table->string('email', 100)->unique();
            $table->string('password', 255);
            $table->string('no_hp', 20)->nullable();
            $table->string('role', 30);
        });

        Schema::create('orang_tua', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('users_id');
            $table->string('nik', 20)->unique();
            $table->string('hubungan_dengan_balita', 50)->nullable();
            $table->string('jenis_kelamin', 10)->nullable();
            $table->text('alamat');
            $table->string('foto_profil', 255)->nullable();
        });
    }
}
