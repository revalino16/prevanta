<?php

namespace Tests\Feature\Http\Controllers\Kader;

use App\Http\Controllers\Kader\NotifikasiController;
use App\Models\Users;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NotifikasiControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $this->withoutVite();
        $this->createUsersSchema();
        Cache::forget(NotifikasiController::CACHE_KEY);
    }

    public function test_kader_can_delete_a_single_rejection_notification(): void
    {
        $kader = $this->createUser('Ibu Kader Mawar', 'kader');
        $this->seedNotifications([
            $this->makeNotification('notif-1', 'Arka Putra Pratama'),
            $this->makeNotification('notif-2', 'Nadia Azzahra'),
        ]);

        $response = $this->actingAs($kader)
            ->deleteJson(route('kader.notifikasi.destroy', ['notificationId' => 'notif-1']));

        $response
            ->assertOk()
            ->assertExactJson([
                'ok' => true,
                'remaining_count' => 1,
                'unread_count' => 1,
            ]);

        $remaining = Cache::get(NotifikasiController::CACHE_KEY, []);
        $this->assertCount(1, $remaining);
        $this->assertSame('notif-2', $remaining[0]['id']);
    }

    public function test_deleting_last_notification_clears_cache_key(): void
    {
        $kader = $this->createUser('Ibu Kader Mawar', 'kader');
        $this->seedNotifications([
            $this->makeNotification('notif-only', 'Arka Putra Pratama'),
        ]);

        $response = $this->actingAs($kader)
            ->deleteJson(route('kader.notifikasi.destroy', ['notificationId' => 'notif-only']));

        $response
            ->assertOk()
            ->assertExactJson([
                'ok' => true,
                'remaining_count' => 0,
                'unread_count' => 0,
            ]);

        $this->assertFalse(Cache::has(NotifikasiController::CACHE_KEY));
    }

    public function test_deleting_missing_notification_returns_not_found(): void
    {
        $kader = $this->createUser('Ibu Kader Mawar', 'kader');
        $this->seedNotifications([
            $this->makeNotification('notif-1', 'Arka Putra Pratama'),
        ]);

        $response = $this->actingAs($kader)
            ->deleteJson(route('kader.notifikasi.destroy', ['notificationId' => 'tidak-ada']));

        $response
            ->assertNotFound()
            ->assertExactJson([
                'ok' => false,
                'message' => 'Notifikasi tidak ditemukan.',
            ]);

        $this->assertCount(1, Cache::get(NotifikasiController::CACHE_KEY, []));
    }

    public function test_kader_can_delete_all_rejection_notifications(): void
    {
        $kader = $this->createUser('Ibu Kader Mawar', 'kader');
        $this->seedNotifications([
            $this->makeNotification('notif-1', 'Arka Putra Pratama'),
            $this->makeNotification('notif-2', 'Nadia Azzahra'),
            $this->makeNotification('notif-3', 'Rafi Pratama'),
        ]);

        $response = $this->actingAs($kader)
            ->deleteJson(route('kader.notifikasi.destroy-all'));

        $response
            ->assertOk()
            ->assertExactJson([
                'ok' => true,
                'remaining_count' => 0,
                'unread_count' => 0,
            ]);

        $this->assertFalse(Cache::has(NotifikasiController::CACHE_KEY));
    }

    public function test_non_kader_users_cannot_delete_rejection_notifications(): void
    {
        $bidan = $this->createUser('Bidan Sari', 'bidan');
        $orangTua = $this->createUser('Ibu Rina', 'orang_tua');
        $this->seedNotifications([
            $this->makeNotification('notif-1', 'Arka Putra Pratama'),
        ]);

        $this->actingAs($bidan)
            ->deleteJson(route('kader.notifikasi.destroy', ['notificationId' => 'notif-1']))
            ->assertForbidden();

        $this->actingAs($bidan)
            ->deleteJson(route('kader.notifikasi.destroy-all'))
            ->assertForbidden();

        $this->actingAs($orangTua)
            ->deleteJson(route('kader.notifikasi.destroy', ['notificationId' => 'notif-1']))
            ->assertForbidden();

        $this->assertCount(1, Cache::get(NotifikasiController::CACHE_KEY, []));
    }

    public function test_guest_cannot_delete_rejection_notifications(): void
    {
        $this->seedNotifications([
            $this->makeNotification('notif-1', 'Arka Putra Pratama'),
        ]);

        $this->deleteJson(route('kader.notifikasi.destroy', ['notificationId' => 'notif-1']))
            ->assertUnauthorized();

        $this->deleteJson(route('kader.notifikasi.destroy-all'))
            ->assertUnauthorized();
    }

    public function test_kader_layout_renders_delete_controls_and_confirmation_modal(): void
    {
        $kader = $this->createUser('Ibu Kader Mawar', 'kader');
        $this->seedNotifications([
            $this->makeNotification('notif-1', 'Arka Putra Pratama'),
        ]);

        $this->actingAs($kader);

        $view = $this->view('kader.layouts.kader');

        $view->assertSee('id="kaderNotifConfirmModal"', false);
        $view->assertSee('Hapus Notifikasi Penolakan?');
        $view->assertSee('id="kaderNotifDeleteAllBtn"', false);
        $view->assertSee('Hapus Semua');
        $view->assertSee('data-notif-id="notif-1"', false);
        $view->assertSee('Arka Putra Pratama');
    }

    /**
     * @param  list<array<string, mixed>>  $notifications
     */
    private function seedNotifications(array $notifications): void
    {
        Cache::put(NotifikasiController::CACHE_KEY, $notifications, now('Asia/Jakarta')->addMonths(3));
    }

    /**
     * @return array<string, mixed>
     */
    private function makeNotification(string $id, string $namaBalita): array
    {
        $now = now('Asia/Jakarta');

        return [
            'id' => $id,
            'nama_balita' => $namaBalita,
            'nik_balita' => '3512010809260003',
            'tanggal_pengukuran' => '03 Okt 2026',
            'created_at' => $now->format('d M Y H:i'),
            'expires_at' => $now->copy()->addMonths(3)->timestamp,
            'read_by' => [],
        ];
    }

    private function createUser(string $nama, string $role): Users
    {
        static $counter = 1;
        $counter++;

        return Users::create([
            'nama' => $nama,
            'email' => "user{$counter}@prevanta.test",
            'password' => bcrypt('password'),
            'no_hp' => '081234567890',
            'role' => $role,
        ]);
    }

    private function createUsersSchema(): void
    {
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
    }
}
