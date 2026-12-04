<?php

namespace App\Http\Controllers\Kader;

use App\Http\Controllers\Controller;
use App\Services\KaderRejectionNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public const CACHE_KEY = KaderRejectionNotificationService::CACHE_KEY;

    public function __construct(
        private readonly KaderRejectionNotificationService $notificationService
    ) {}

    public function markAsRead(Request $request): JsonResponse
    {
        $userId = $request->user()?->getKey();
        $this->notificationService->markAllAsRead(is_numeric($userId) ? (int) $userId : null);

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request, string $notificationId): JsonResponse|RedirectResponse
    {
        $userId = $request->user()?->getKey();
        $result = $this->notificationService->deleteById(
            $notificationId,
            is_numeric($userId) ? (int) $userId : null
        );

        if ($result === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Notifikasi tidak ditemukan.',
                ], 404);
            }

            return redirect()->back()->with('error', 'Notifikasi tidak ditemukan.');
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'remaining_count' => $result['remaining_count'],
                'unread_count' => $result['unread_count'],
            ]);
        }

        return redirect()->back()->with('success', 'Notifikasi penolakan berhasil dihapus.');
    }

    public function destroyAll(Request $request): JsonResponse|RedirectResponse
    {
        $this->notificationService->deleteAll();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'remaining_count' => 0,
                'unread_count' => 0,
            ]);
        }

        return redirect()->back()->with('success', 'Semua notifikasi penolakan berhasil dihapus.');
    }
}
