<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\KaderRejectionNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KaderNotifikasiController extends Controller
{
    public function __construct(
        private readonly KaderRejectionNotificationService $notificationService
    ) {}

    /**
     * GET /api/kader/notifikasi
     * Mengambil daftar notifikasi penolakan pengukuran dari Bidan untuk role Kader.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()?->getKey();
        $data = $this->notificationService->listForUser(is_numeric($userId) ? (int) $userId : null);

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    /**
     * POST /api/kader/notifikasi/baca
     * Menandai seluruh notifikasi penolakan aktif sebagai sudah dibaca oleh Kader saat ini.
     */
    public function markAsRead(Request $request): JsonResponse
    {
        $userId = $request->user()?->getKey();
        $result = $this->notificationService->markAllAsRead(is_numeric($userId) ? (int) $userId : null);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi penolakan ditandai sudah dibaca.',
            'data' => $result,
        ]);
    }

    /**
     * DELETE /api/kader/notifikasi/{notificationId}
     * Menghapus satu notifikasi penolakan berdasarkan ID.
     */
    public function destroy(Request $request, string $notificationId): JsonResponse
    {
        $userId = $request->user()?->getKey();
        $result = $this->notificationService->deleteById(
            $notificationId,
            is_numeric($userId) ? (int) $userId : null
        );

        if ($result === null) {
            return response()->json([
                'success' => false,
                'message' => 'Notifikasi tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi penolakan berhasil dihapus.',
            'data' => $result,
        ]);
    }

    /**
     * DELETE /api/kader/notifikasi
     * Menghapus seluruh notifikasi penolakan sekaligus.
     */
    public function destroyAll(): JsonResponse
    {
        $result = $this->notificationService->deleteAll();

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi penolakan berhasil dihapus.',
            'data' => $result,
        ]);
    }
}
