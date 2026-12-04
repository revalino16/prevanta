<?php

namespace Tests\Feature\Api;

use App\Models\Users;
use App\Services\KaderRejectionNotificationService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class KaderNotifikasiApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $this->createUsersSchema();
        Cache::forget(KaderRejectionNotificationService::CACHE_KEY);
    }

    public function test_kader_can_list_active_rejection_notifications_and_filters_expired(): void
    {
        $kader = $this->createUser('Ibu Kader Melati', 'kader');
        $this->seedNotifications([
            $this->makeNotification('notif-1', 'Arka Putra Pratama', readBy: []),
            $this->makeNotification('notif-2', 'Nadia Azzahra', readBy: [$kader->id]),
            $this->makeNotification('notif-expired', 'Balita Lama', expired: true),
        ]);

        Sanctum::actingAs($kader);

        $this->getJson('/api/kader/notifikasi')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_count', 2)
            ->assertJsonPath('data.unread_count', 1)
            ->assertJsonCount(2, 'data.notifications')
            ->assertJsonPath('data.notifications.0.id', 'notif-1')
            ->assertJsonPath('data.notifications.0.is_unread', true)
            ->assertJsonPath('data.notifications.1.id', 'notif-2')
            ->assertJsonPath('data.notifications.1.is_unread', false);
    }

    public function test_kader_can_mark_all_rejection_notifications_as_read(): void
    {
        $kader = $this->createUser('Ibu Kader Melati', 'kader');
        $this->seedNotifications([
            $this->makeNotification('notif-1', 'Arka Putra Pratama'),
            $this->makeNotification('notif-2', 'Nadia Azzahra'),
        ]);

        Sanctum::actingAs($kader);

        $this->postJson('/api/kader/notifikasi/baca')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_count', 2)
            ->assertJsonPath('data.unread_count', 0);

        $this->getJson('/api/kader/notifikasi')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0)
            ->assertJsonPath('data.notifications.0.is_unread', false)
            ->assertJsonPath('data.notifications.1.is_unread', false);
    }

    public function test_kader_can_delete_single_notification_and_clears_cache_when_empty(): void
    {
        $kader = $this->createUser('Ibu Kader Melati', 'kader');
        $this->seedNotifications([
            $this->makeNotification('notif-1', 'Arka Putra Pratama'),
            $this->makeNotification('notif-2', 'Nadia Azzahra'),
        ]);

        Sanctum::actingAs($kader);

        $this->deleteJson('/api/kader/notifikasi/notif-1')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.remaining_count', 1)
            ->assertJsonPath('data.unread_count', 1);

        $this->deleteJson('/api/kader/notifikasi/notif-2')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.remaining_count', 0)
            ->assertJsonPath('data.unread_count', 0);

        $this->assertFalse(Cache::has(KaderRejectionNotificationService::CACHE_KEY));
    }

    public function test_deleting_missing_notification_returns_404(): void
    {
        $kader = $this->createUser('Ibu Kader Melati', 'kader');
        $this->seedNotifications([
            $this->makeNotification('notif-1', 'Arka Putra Pratama'),
        ]);

        Sanctum::actingAs($kader);

        $this->deleteJson('/api/kader/notifikasi/tidak-ditemukan')
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Notifikasi tidak ditemukan.');
    }

    public function test_kader_can_delete_all_notifications(): void
    {
        $kader = $this->createUser('Ibu Kader Melati', 'kader');
        $this->seedNotifications([
            $this->makeNotification('notif-1', 'Arka Putra Pratama'),
            $this->makeNotification('notif-2', 'Nadia Azzahra'),
        ]);

        Sanctum::actingAs($kader);

        $this->deleteJson('/api/kader/notifikasi')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.remaining_count', 0)
            ->assertJsonPath('data.unread_count', 0);

        $this->assertFalse(Cache::has(KaderRejectionNotificationService::CACHE_KEY));
    }

    #[TestWith(['bidan'])]
    #[TestWith(['orang_tua'])]
    public function test_non_kader_roles_cannot_access_kader_notifications(string $role): void
    {
        $user = $this->createUser('Pengguna Non Kader', $role);
        $this->seedNotifications([
            $this->makeNotification('notif-1', 'Arka Putra Pratama'),
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/kader/notifikasi')->assertForbidden();
        $this->postJson('/api/kader/notifikasi/baca')->assertForbidden();
        $this->deleteJson('/api/kader/notifikasi/notif-1')->assertForbidden();
        $this->deleteJson('/api/kader/notifikasi')->assertForbidden();

        $this->assertCount(1, Cache::get(KaderRejectionNotificationService::CACHE_KEY, []));
    }

    public function test_guest_cannot_access_kader_notifications(): void
    {
        $this->getJson('/api/kader/notifikasi')->assertUnauthorized();
        $this->postJson('/api/kader/notifikasi/baca')->assertUnauthorized();
        $this->deleteJson('/api/kader/notifikasi/notif-1')->assertUnauthorized();
        $this->deleteJson('/api/kader/notifikasi')->assertUnauthorized();
    }

    /**
     * @param  list<array<string, mixed>>  $notifications
     */
    private function seedNotifications(array $notifications): void
    {
        Cache::put(
            KaderRejectionNotificationService::CACHE_KEY,
            $notifications,
            now('Asia/Jakarta')->addMonths(3)
        );
    }

    /**
     * @param  list<int>  $readBy
     * @return array<string, mixed>
     */
    private function makeNotification(
        string $id,
        string $namaBalita,
        array $readBy = [],
        bool $expired = false
    ): array {
        $now = now('Asia/Jakarta');

        return [
            'id' => $id,
            'nama_balita' => $namaBalita,
            'nik_balita' => '3512010809260003',
            'tanggal_pengukuran' => '04 Okt 2026',
            'created_at' => $now->format('d M Y H:i'),
            'expires_at' => $expired
                ? $now->copy()->subDay()->timestamp
                : $now->copy()->addMonths(3)->timestamp,
            'read_by' => $readBy,
        ];
    }

    private function createUser(string $nama, string $role): Users
    {
        static $counter = 1;
        $counter++;

        return Users::create([
            'nama' => $nama,
            'email' => "kader_notif_{$counter}@prevanta.test",
            'password' => Hash::make('password123'),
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
