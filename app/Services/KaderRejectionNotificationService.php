<?php

namespace App\Services;

use App\Models\Pengukuran;
use App\Models\UserDeviceToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class KaderRejectionNotificationService
{
    public const CACHE_KEY = 'kader_rejection_notifications';

    public const MAX_ITEMS = 30;

    public const TTL_MONTHS = 3;

    public function __construct(
        private readonly FcmHttpV1Service $fcmService
    ) {}

    /**
     * Catat notifikasi penolakan pengukuran ke cache bersama (Web & Mobile)
     * dan kirim push FCM best-effort ke perangkat aktif milik Kader.
     *
     * @return array<string, mixed>
     */
    public function recordRejection(Pengukuran $pengukuran): array
    {
        $now = now('Asia/Jakarta');
        $namaBalita = $pengukuran->balita?->nama ?? 'balita';
        $nikBalita = $pengukuran->balita?->nik ?? '-';
        $tanggalUkur = $pengukuran->tanggal_pengukuran?->locale('id')->translatedFormat('d M Y') ?? '-';

        $entry = [
            'id' => (string) Str::uuid(),
            'nama_balita' => $namaBalita,
            'nik_balita' => $nikBalita,
            'tanggal_pengukuran' => $tanggalUkur,
            'created_at' => $now->format('d M Y H:i'),
            'expires_at' => $now->copy()->addMonths(self::TTL_MONTHS)->timestamp,
            'read_by' => [],
        ];

        $notifications = $this->getActiveNotifications();
        array_unshift($notifications, $entry);

        Cache::put(
            self::CACHE_KEY,
            array_slice($notifications, 0, self::MAX_ITEMS),
            $now->copy()->addMonths(self::TTL_MONTHS)
        );

        $this->sendPushToKaders($entry);

        return $entry;
    }

    /**
     * Ambil seluruh notifikasi aktif (belum kedaluwarsa) dari cache bersama.
     *
     * @return list<array<string, mixed>>
     */
    public function getActiveNotifications(): array
    {
        $nowTimestamp = now('Asia/Jakarta')->timestamp;

        return array_values(array_filter(
            Cache::get(self::CACHE_KEY, []),
            static fn (array $item): bool => ($item['expires_at'] ?? PHP_INT_MAX) > $nowTimestamp
        ));
    }

    /**
     * Susun payload daftar notifikasi siap kirim untuk API Mobile beserta jumlah unread.
     *
     * @return array{notifications: list<array<string, mixed>>, total_count: int, unread_count: int}
     */
    public function listForUser(?int $userId): array
    {
        $active = $this->getActiveNotifications();
        $unreadCount = 0;

        $mapped = array_map(function (array $item) use ($userId, &$unreadCount): array {
            $isUnread = ! ($userId !== null && in_array($userId, $item['read_by'] ?? [], true));
            if ($isUnread) {
                $unreadCount++;
            }

            return [
                'id' => (string) ($item['id'] ?? ''),
                'nama_balita' => (string) ($item['nama_balita'] ?? '-'),
                'nik_balita' => (string) ($item['nik_balita'] ?? '-'),
                'tanggal_pengukuran' => (string) ($item['tanggal_pengukuran'] ?? '-'),
                'created_at' => (string) ($item['created_at'] ?? ''),
                'is_unread' => $isUnread,
            ];
        }, $active);

        return [
            'notifications' => $mapped,
            'total_count' => count($mapped),
            'unread_count' => $unreadCount,
        ];
    }

    /**
     * Tandai seluruh notifikasi aktif sebagai sudah dibaca oleh user Kader tertentu.
     *
     * @return array{total_count: int, unread_count: int}
     */
    public function markAllAsRead(?int $userId): array
    {
        $notifications = $this->getActiveNotifications();

        if ($notifications === []) {
            return [
                'total_count' => 0,
                'unread_count' => 0,
            ];
        }

        $updated = array_map(function (array $item) use ($userId): array {
            $readBy = $item['read_by'] ?? [];
            if ($userId !== null && ! in_array($userId, $readBy, true)) {
                $readBy[] = $userId;
            }
            $item['read_by'] = $readBy;

            return $item;
        }, $notifications);

        Cache::put(self::CACHE_KEY, $updated, now('Asia/Jakarta')->addMonths(self::TTL_MONTHS));

        return [
            'total_count' => count($updated),
            'unread_count' => 0,
        ];
    }

    /**
     * Hapus satu notifikasi berdasarkan ID. Mengembalikan null jika ID tidak ditemukan.
     *
     * @return array{remaining_count: int, unread_count: int}|null
     */
    public function deleteById(string $notificationId, ?int $userId): ?array
    {
        $notifications = $this->getActiveNotifications();
        $found = false;
        $remaining = [];

        foreach ($notifications as $item) {
            if (($item['id'] ?? null) === $notificationId) {
                $found = true;

                continue;
            }

            $remaining[] = $item;
        }

        if (! $found) {
            return null;
        }

        if ($remaining === []) {
            Cache::forget(self::CACHE_KEY);
        } else {
            Cache::put(self::CACHE_KEY, $remaining, now('Asia/Jakarta')->addMonths(self::TTL_MONTHS));
        }

        $unreadCount = count(array_filter(
            $remaining,
            static fn (array $item): bool => ! ($userId !== null && in_array($userId, $item['read_by'] ?? [], true))
        ));

        return [
            'remaining_count' => count($remaining),
            'unread_count' => $unreadCount,
        ];
    }

    /**
     * Hapus seluruh notifikasi penolakan dari cache.
     *
     * @return array{remaining_count: int, unread_count: int}
     */
    public function deleteAll(): array
    {
        Cache::forget(self::CACHE_KEY);

        return [
            'remaining_count' => 0,
            'unread_count' => 0,
        ];
    }

    /**
     * Kirim push notification best-effort (non-blocking) ke perangkat aktif milik Kader.
     *
     * @param  array<string, mixed>  $entry
     */
    private function sendPushToKaders(array $entry): void
    {
        if (! $this->fcmService->isEnabled()) {
            return;
        }

        try {
            $devices = UserDeviceToken::query()
                ->where('is_active', true)
                ->whereHas('user', static fn ($query) => $query->where('role', 'kader'))
                ->get();

            if ($devices->isEmpty()) {
                return;
            }

            $namaBalita = (string) ($entry['nama_balita'] ?? 'balita');
            $tanggalUkur = (string) ($entry['tanggal_pengukuran'] ?? '-');
            $notifId = (string) ($entry['id'] ?? '');

            $title = 'Pengukuran Balita Ditolak Bidan';
            $body = "Pengukuran {$namaBalita} ({$tanggalUkur}) ditolak bidan. Silakan lakukan pengukuran ulang.";

            foreach ($devices as $device) {
                $data = [
                    'type' => 'pengukuran_ditolak',
                    'notification_id' => $notifId,
                    'notif_key' => 'rejection_'.$notifId,
                    'route' => '/kader/notifikasi',
                    'nama_balita' => $namaBalita,
                    'nik_balita' => (string) ($entry['nik_balita'] ?? '-'),
                    'tanggal_pengukuran' => $tanggalUkur,
                    'sound' => (string) $device->preferred_sound,
                    'channel_id' => $device->resolveAndroidChannelId(),
                ];

                $this->fcmService->sendToDevice($device, $title, $body, $data, 86400);
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim FCM push penolakan pengukuran ke kader.', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
