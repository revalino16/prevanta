<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserDeviceToken;
use App\Services\JadwalNotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeviceTokenController extends Controller
{
    /**
     * POST /api/device-tokens
     * Mendaftarkan atau memperbarui FCM token perangkat milik user yang sedang login.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fcm_token' => ['required', 'string', 'min:10', 'max:255'],
            'platform' => ['nullable', 'string', Rule::in(['android', 'ios', 'web'])],
            'device_name' => ['nullable', 'string', 'max:100'],
            'preferred_sound' => ['nullable', 'string', Rule::in(UserDeviceToken::ALLOWED_SOUNDS)],
            'reminder_preferences' => ['nullable', 'array'],
            'reminder_preferences.realtime' => ['sometimes', 'boolean'],
            'reminder_preferences.h3' => ['sometimes', 'boolean'],
            'reminder_preferences.h1' => ['sometimes', 'boolean'],
            'reminder_preferences.hari_h' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        $existing = UserDeviceToken::where('fcm_token', $validated['fcm_token'])->first();

        $preferences = array_merge(
            UserDeviceToken::defaultReminderPreferences(),
            is_array($existing?->reminder_preferences) ? $existing->reminder_preferences : [],
            $validated['reminder_preferences'] ?? []
        );

        $token = UserDeviceToken::updateOrCreate(
            ['fcm_token' => $validated['fcm_token']],
            [
                'users_id' => $user->id,
                'platform' => $validated['platform'] ?? 'android',
                'device_name' => $validated['device_name'] ?? $existing?->device_name,
                'preferred_sound' => $validated['preferred_sound'] ?? $existing?->preferred_sound ?? UserDeviceToken::SOUND_CHIME,
                'reminder_preferences' => $preferences,
                'is_active' => true,
                'last_used_at' => Carbon::now('Asia/Jakarta'),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Token perangkat berhasil didaftarkan.',
            'data' => [
                'id' => $token->id,
                'platform' => $token->platform,
                'preferred_sound' => $token->preferred_sound,
                'reminder_preferences' => $token->reminder_preferences,
                'is_active' => $token->is_active,
            ],
        ]);
    }

    /**
     * PATCH /api/device-tokens/preferences
     * Memperbarui suara kustom & toggle pengingat tanpa perlu login ulang.
     */
    public function updatePreferences(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fcm_token' => ['nullable', 'string', 'max:255'],
            'preferred_sound' => ['nullable', 'string', Rule::in(UserDeviceToken::ALLOWED_SOUNDS)],
            'reminder_preferences' => ['nullable', 'array'],
            'reminder_preferences.realtime' => ['sometimes', 'boolean'],
            'reminder_preferences.h3' => ['sometimes', 'boolean'],
            'reminder_preferences.h1' => ['sometimes', 'boolean'],
            'reminder_preferences.hari_h' => ['sometimes', 'boolean'],
        ]);

        $query = UserDeviceToken::where('users_id', $request->user()->id)
            ->where('is_active', true);

        if (! empty($validated['fcm_token'])) {
            $query->where('fcm_token', $validated['fcm_token']);
        }

        $tokens = $query->get();
        foreach ($tokens as $device) {
            if (! empty($validated['preferred_sound'])) {
                $device->preferred_sound = $validated['preferred_sound'];
            }
            if (isset($validated['reminder_preferences'])) {
                $device->reminder_preferences = array_merge(
                    UserDeviceToken::defaultReminderPreferences(),
                    is_array($device->reminder_preferences) ? $device->reminder_preferences : [],
                    $validated['reminder_preferences']
                );
            }
            $device->last_used_at = Carbon::now('Asia/Jakarta');
            $device->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Preferensi notifikasi berhasil diperbarui.',
            'data' => [
                'updated_devices' => $tokens->count(),
            ],
        ]);
    }

    /**
     * DELETE /api/device-tokens
     * Menonaktifkan token perangkat saat user logout agar tidak salah kirim notifikasi.
     */
    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'fcm_token' => ['required', 'string', 'max:255'],
        ]);

        UserDeviceToken::where('users_id', $request->user()->id)
            ->where('fcm_token', $validated['fcm_token'])
            ->update(['is_active' => false]);

        return response()->json([
            'success' => true,
            'message' => 'Token perangkat berhasil dinonaktifkan.',
        ]);
    }

    /**
     * POST /api/notifikasi/test
     * Mengirim 1 push percobaan FCM ke perangkat aktif milik user (Orang Tua & Kader).
     */
    public function test(Request $request, JadwalNotificationService $notificationService): JsonResponse
    {
        $validated = $request->validate([
            'fcm_token' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $notificationService->sendTestPushToUser(
            $request->user(),
            $validated['fcm_token'] ?? null
        );

        return response()->json([
            'success' => $result['sent'] > 0,
            'message' => $result['message'],
            'data' => $result,
        ], $result['sent'] > 0 ? 200 : 422);
    }
}