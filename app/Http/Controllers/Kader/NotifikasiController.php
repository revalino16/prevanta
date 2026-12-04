<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NotifikasiController extends Controller
{
    public const CACHE_KEY = 'kader_rejection_notifications';

    public function markAsRead(Request $request): JsonResponse
    {
        $userId = $request->user()?->getKey();
        $notifications = $this->getActiveNotifications();

        $updated = array_map(function (array $item) use ($userId): array {
            $readBy = $item['read_by'] ?? [];
            if ($userId && ! in_array($userId, $readBy, true)) {
                $readBy[] = $userId;
            }
            $item['read_by'] = $readBy;

            return $item;
        }, $notifications);

        Cache::put(self::CACHE_KEY, $updated, now('Asia/Jakarta')->addMonths(3));

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request, string $notificationId): JsonResponse|RedirectResponse
    {
        $userId = $request->user()?->getKey();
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
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Notifikasi tidak ditemukan.',
                ], 404);
            }

            return redirect()->back()->with('error', 'Notifikasi tidak ditemukan.');
        }

        if ($remaining === []) {
            Cache::forget(self::CACHE_KEY);
        } else {
            Cache::put(self::CACHE_KEY, $remaining, now('Asia/Jakarta')->addMonths(3));
        }

        $unreadCount = count(array_filter(
            $remaining,
            static fn (array $item): bool => ! in_array($userId, $item['read_by'] ?? [], true)
        ));

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'remaining_count' => count($remaining),
                'unread_count' => $unreadCount,
            ]);
        }

        return redirect()->back()->with('success', 'Notifikasi penolakan berhasil dihapus.');
    }

    public function destroyAll(Request $request): JsonResponse|RedirectResponse
    {
        Cache::forget(self::CACHE_KEY);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'remaining_count' => 0,
                'unread_count' => 0,
            ]);
        }

        return redirect()->back()->with('success', 'Semua notifikasi penolakan berhasil dihapus.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getActiveNotifications(): array
    {
        $nowTimestamp = now('Asia/Jakarta')->timestamp;

        return array_values(array_filter(
            Cache::get(self::CACHE_KEY, []),
            static fn (array $item): bool => ($item['expires_at'] ?? PHP_INT_MAX) > $nowTimestamp
        ));
    }
}
