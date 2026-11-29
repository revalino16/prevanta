<?php

namespace App\Services;

use App\Models\UserDeviceToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmHttpV1Service
{
    private const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public function isEnabled(): bool
    {
        return (bool) config('services.fcm.enabled', false);
    }

    /**
     * Kirim satu push notification ke perangkat via FCM HTTP v1 API.
     *
     * @param  array<string, scalar|null>  $data
     * @return array{success: bool, unregistered: bool, error: ?string}
     */
    public function sendToDevice(
        UserDeviceToken $device,
        string $title,
        string $body,
        array $data = [],
        int $ttlSeconds = 86400
    ): array {
        if (! $this->isEnabled()) {
            return ['success' => false, 'unregistered' => false, 'error' => 'FCM dinonaktifkan (FCM_ENABLED=false).'];
        }

        $credentials = $this->loadCredentials();
        if ($credentials === null) {
            return ['success' => false, 'unregistered' => false, 'error' => 'File service-account.json tidak ditemukan atau tidak valid.'];
        }

        $projectId = (string) (config('services.fcm.project_id') ?: ($credentials['project_id'] ?? ''));
        if ($projectId === '') {
            return ['success' => false, 'unregistered' => false, 'error' => 'FCM_PROJECT_ID belum dikonfigurasi.'];
        }

        $accessToken = $this->getAccessToken($credentials, $projectId);
        if ($accessToken === null) {
            return ['success' => false, 'unregistered' => false, 'error' => 'Gagal mendapatkan OAuth2 access token Google.'];
        }

        // FCM HTTP v1 mewajibkan seluruh nilai pada field data berupa string
        $stringData = [];
        foreach ($data as $key => $value) {
            $stringData[(string) $key] = $value === null ? '' : (string) $value;
        }

        $androidNotification = [
            'channel_id' => $device->resolveAndroidChannelId(),
            'icon' => 'ic_stat_prevanta',
            'color' => '#A63A55',
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            'default_vibrate_timings' => true,
        ];

        $androidSound = $device->resolveAndroidSoundName();
        if ($androidSound !== null) {
            $androidNotification['sound'] = $androidSound;
        }

        $message = [
            'token' => $device->fcm_token,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
            'data' => $stringData,
            'android' => [
                'priority' => 'HIGH',
                'ttl' => "{$ttlSeconds}s",
                'notification' => $androidNotification,
            ],
            'apns' => [
                'headers' => [
                    'apns-priority' => '10',
                ],
                'payload' => [
                    'aps' => [
                        'alert' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'sound' => $device->resolveIosSoundName(),
                        'badge' => 1,
                        'mutable-content' => 1,
                    ],
                ],
            ],
        ];

        try {
            $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->timeout(10)
                ->post($url, ['message' => $message]);

            if ($response->successful()) {
                return ['success' => true, 'unregistered' => false, 'error' => null];
            }

            $errorJson = $response->json();
            $errorMessage = (string) data_get($errorJson, 'error.message', $response->body());
            $fcmErrorCode = (string) data_get($errorJson, 'error.details.0.errorCode', '');
            $statusString = (string) data_get($errorJson, 'error.status', '');

            $isUnregistered = $response->status() === 404
                || $fcmErrorCode === 'UNREGISTERED'
                || ($response->status() === 400 && str_contains(strtolower($errorMessage), 'not a valid fcm registration token'))
                || $statusString === 'NOT_FOUND';

            if ($isUnregistered) {
                $device->update(['is_active' => false]);
            }

            Log::warning('FCM HTTP v1 gagal mengirim notifikasi', [
                'device_id' => $device->id,
                'status' => $response->status(),
                'error_code' => $fcmErrorCode,
                'message' => $errorMessage,
            ]);

            return [
                'success' => false,
                'unregistered' => $isUnregistered,
                'error' => $errorMessage,
            ];
        } catch (\Throwable $e) {
            Log::error('Exception saat kirim FCM HTTP v1: '.$e->getMessage(), [
                'device_id' => $device->id,
            ]);

            return [
                'success' => false,
                'unregistered' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadCredentials(): ?array
    {
        $configuredPath = (string) config('services.fcm.credentials_path', 'storage/app/firebase/service-account.json');
        $fullPath = $this->resolvePath($configuredPath);

        if (! is_file($fullPath)) {
            Log::error("File kredensial FCM tidak ditemukan di: {$fullPath}");

            return null;
        }

        $decoded = json_decode((string) file_get_contents($fullPath), true);
        if (! is_array($decoded) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
            Log::error("Isi file kredensial FCM tidak valid di: {$fullPath}");

            return null;
        }

        return $decoded;
    }

    private function resolvePath(string $path): string
    {
        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    private function getAccessToken(array $credentials, string $projectId): ?string
    {
        $cacheKey = 'fcm_oauth_access_token_'.md5($projectId.'|'.$credentials['client_email']);

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $jwt = $this->createSignedJwt($credentials);
        if ($jwt === null) {
            return null;
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post(self::OAUTH_TOKEN_URL, [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if (! $response->successful()) {
                Log::error('Gagal menukar JWT ke OAuth2 token Google', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            $token = $response->json('access_token');
            $expiresIn = (int) $response->json('expires_in', 3600);

            if (! is_string($token) || $token === '') {
                return null;
            }

            // Cache 5 menit lebih pendek dari masa berlaku token agar selalu segar
            $ttl = max(60, $expiresIn - 300);
            Cache::put($cacheKey, $token, $ttl);

            return $token;
        } catch (\Throwable $e) {
            Log::error('Exception OAuth2 Google FCM: '.$e->getMessage());

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    private function createSignedJwt(array $credentials): ?string
    {
        $now = time();
        $header = $this->base64UrlEncode((string) json_encode([
            'alg' => 'RS256',
            'typ' => 'JWT',
        ]));

        $claims = $this->base64UrlEncode((string) json_encode([
            'iss' => $credentials['client_email'],
            'scope' => self::FCM_SCOPE,
            'aud' => self::OAUTH_TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $unsigned = "{$header}.{$claims}";
        $signature = '';
        $signed = openssl_sign($unsigned, $signature, (string) $credentials['private_key'], OPENSSL_ALGO_SHA256);

        if (! $signed) {
            Log::error('openssl_sign gagal membuat JWT FCM.');

            return null;
        }

        return $unsigned.'.'.$this->base64UrlEncode($signature);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}