<?php

namespace App\Services;

use App\Jobs\SendJadwalPushJob;
use App\Models\Jadwal;
use App\Models\JadwalNotificationLog;
use App\Models\UserDeviceToken;
use App\Models\Users;
use Carbon\Carbon;

class JadwalNotificationService
{
    /**
     * Target role penerima notifikasi acara Posyandu (sesuai keputusan v1.1).
     *
     * @var array<int, string>
     */
    public const TARGET_ROLES = ['orang_tua', 'kader'];

    public function __construct(
        private readonly FcmHttpV1Service $fcmService
    ) {}

    public function notifyJadwalCreated(Jadwal $jadwal): void
    {
        $this->enqueueJadwalEvent($jadwal, 'created');
    }

    public function notifyJadwalUpdated(Jadwal $jadwal): void
    {
        $this->enqueueJadwalEvent($jadwal, 'updated');
    }

    public function notifyJadwalCancelled(Jadwal $jadwal): void
    {
        $this->enqueueJadwalEvent($jadwal, 'cancelled');
    }

    /**
     * Kirim pengingat terjadwal (reminder_h3, reminder_h1, reminder_hari_h).
     * Mengembalikan false jika sudah pernah dikirim pada tanggal yang sama (anti-duplikat).
     */
    public function triggerScheduledReminder(
        Jadwal $jadwal,
        string $eventType,
        Carbon $referenceDate,
        bool $dryRun = false
    ): bool {
        $scheduledDate = $referenceDate->toDateString();

        $alreadySent = JadwalNotificationLog::where('jadwal_id', $jadwal->id)
            ->where('event_type', $eventType)
            ->whereDate('scheduled_for_date', $scheduledDate)
            ->exists();

        if ($alreadySent) {
            return false;
        }

        if ($dryRun) {
            return true;
        }

        $this->enqueueJadwalEvent($jadwal, $eventType, $scheduledDate);

        return true;
    }

    /**
     * Eksekusi pengiriman push berdasarkan snapshot DTO dari Job.
     *
     * @param  array<string, mixed>  $payload
     */
    public function processPayload(array $payload): array
    {
        $jadwalId = (int) ($payload['jadwal_id'] ?? 0);
        $eventType = (string) ($payload['event_type'] ?? 'created');
        $scheduledForDate = (string) ($payload['scheduled_for_date'] ?? Carbon::now('Asia/Jakarta')->toDateString());

        $isReminder = str_starts_with($eventType, 'reminder_');
        if ($isReminder) {
            $alreadySent = JadwalNotificationLog::where('jadwal_id', $jadwalId)
                ->where('event_type', $eventType)
                ->whereDate('scheduled_for_date', $scheduledForDate)
                ->exists();

            if ($alreadySent) {
                return ['sent' => 0, 'failed' => 0, 'skipped' => true];
            }
        }

        [$title, $body] = $this->buildCopy($eventType, $payload);
        $stageCode = $this->resolveStageCode($eventType);
        $notifId = ($jadwalId * 10) + $stageCode;
        $notifKey = "jadwal_{$jadwalId}_{$eventType}_{$scheduledForDate}";
        $ttlSeconds = in_array($eventType, ['updated', 'cancelled'], true) ? 259200 : 86400;

        $devices = UserDeviceToken::query()
            ->with('user:id,role')
            ->where('is_active', true)
            ->whereHas('user', fn ($q) => $q->whereIn('role', self::TARGET_ROLES))
            ->get();

        $sentCount = 0;
        $failedCount = 0;

        foreach ($devices as $device) {
            if (! $device->wantsEvent($eventType)) {
                continue;
            }

            $role = strtolower((string) ($device->user?->role ?? 'orang_tua'));
            $targetRoute = $role === 'kader' ? '/kader/jadwal' : '/ortu/notifikasi';

            $data = [
                'type' => $this->mapClientType($eventType),
                'event_type' => $eventType,
                'jadwal_id' => (string) $jadwalId,
                'notif_id' => (string) $notifId,
                'notif_key' => $notifKey,
                'route' => $targetRoute,
                'jenis_kegiatan' => (string) ($payload['jenis_kegiatan'] ?? 'Kegiatan Posyandu'),
                'tanggal' => (string) ($payload['tanggal'] ?? ''),
                'waktu_mulai' => (string) ($payload['waktu_mulai'] ?? '08:00'),
                'waktu_selesai' => (string) ($payload['waktu_selesai'] ?? '11:30'),
                'waktu_label' => (string) ($payload['waktu_label'] ?? '08.00 - 11.30 WIB'),
                'lokasi' => (string) ($payload['lokasi'] ?? Jadwal::DEFAULT_LOKASI),
                'sound' => (string) $device->preferred_sound,
                'channel_id' => $device->resolveAndroidChannelId(),
            ];

            $result = $this->fcmService->sendToDevice($device, $title, $body, $data, $ttlSeconds);
            if ($result['success']) {
                $sentCount++;
            } else {
                $failedCount++;
            }
        }

        if ($jadwalId > 0) {
            JadwalNotificationLog::updateOrCreate(
                [
                    'jadwal_id' => $jadwalId,
                    'event_type' => $eventType,
                    'scheduled_for_date' => $scheduledForDate,
                ],
                [
                    'sent_count' => $sentCount,
                    'failed_count' => $failedCount,
                    'sent_at' => Carbon::now('Asia/Jakarta'),
                ]
            );
        }

        return ['sent' => $sentCount, 'failed' => $failedCount, 'skipped' => false];
    }

    /**
     * Kirim 1 push percobaan ke perangkat user aktif (untuk tes end-to-end).
     *
     * @return array{sent: int, failed: int, message: string}
     */
    public function sendTestPushToUser(Users $user, ?string $specificToken = null): array
    {
        $query = UserDeviceToken::query()
            ->where('users_id', $user->id)
            ->where('is_active', true);

        if ($specificToken !== null && trim($specificToken) !== '') {
            $query->where('fcm_token', trim($specificToken));
        }

        $devices = $query->get();
        if ($devices->isEmpty()) {
            return [
                'sent' => 0,
                'failed' => 0,
                'message' => 'Belum ada perangkat aktif terdaftar untuk akun ini.',
            ];
        }

        $role = strtolower((string) $user->role);
        $route = $role === 'kader' ? '/kader/jadwal' : '/ortu/notifikasi';
        $sent = 0;
        $failed = 0;

        foreach ($devices as $device) {
            $result = $this->fcmService->sendToDevice(
                $device,
                'Tes Notifikasi Prevanta',
                'Pop-up real-time dan suara kustom Prevanta sudah aktif di perangkat Anda!',
                [
                    'type' => 'test_push',
                    'event_type' => 'test',
                    'jadwal_id' => '0',
                    'notif_id' => '999901',
                    'notif_key' => 'test_'.time(),
                    'route' => $route,
                    'sound' => (string) $device->preferred_sound,
                    'channel_id' => $device->resolveAndroidChannelId(),
                ],
                3600
            );

            if ($result['success']) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'sent' => $sent,
            'failed' => $failed,
            'message' => $sent > 0
                ? "Notifikasi percobaan berhasil dikirim ke {$sent} perangkat."
                : 'Gagal mengirim notifikasi percobaan. Periksa log Laravel & konfigurasi FCM.',
        ];
    }

    private function enqueueJadwalEvent(Jadwal $jadwal, string $eventType, ?string $scheduledForDate = null): void
    {
        $payload = $this->buildSnapshotPayload($jadwal, $eventType, $scheduledForDate);
        $queueConnection = (string) config('services.fcm.queue_connection', 'sync');

        if ($queueConnection === 'sync') {
            SendJadwalPushJob::dispatchSync($payload);

            return;
        }

        SendJadwalPushJob::dispatch($payload)
            ->onConnection($queueConnection)
            ->onQueue('notifications');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSnapshotPayload(Jadwal $jadwal, string $eventType, ?string $scheduledForDate = null): array
    {
        $tanggalCarbon = $jadwal->tanggal ? Carbon::parse($jadwal->tanggal) : Carbon::now('Asia/Jakarta');
        $tanggalLabel = $tanggalCarbon->locale('id')->translatedFormat('l, d F Y');

        return [
            'jadwal_id' => $jadwal->id,
            'event_type' => $eventType,
            'scheduled_for_date' => $scheduledForDate ?? Carbon::now('Asia/Jakarta')->toDateString(),
            'jenis_kegiatan' => (string) $jadwal->jenis_kegiatan,
            'tanggal' => $tanggalCarbon->format('Y-m-d'),
            'tanggal_label' => $tanggalLabel,
            'waktu_mulai' => $jadwal->waktu_mulai_short,
            'waktu_selesai' => $jadwal->waktu_selesai_short,
            'waktu_label' => $jadwal->waktu_label,
            'lokasi' => $jadwal->lokasi ?: Jadwal::DEFAULT_LOKASI,
            'keterangan' => $jadwal->keterangan,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{0: string, 1: string}
     */
    private function buildCopy(string $eventType, array $payload): array
    {
        $kegiatan = (string) ($payload['jenis_kegiatan'] ?? 'Kegiatan Posyandu');
        $tanggalLabel = (string) ($payload['tanggal_label'] ?? $payload['tanggal'] ?? '');
        $waktuLabel = (string) ($payload['waktu_label'] ?? '08.00 - 11.30 WIB');
        $lokasi = (string) ($payload['lokasi'] ?? Jadwal::DEFAULT_LOKASI);

        return match ($eventType) {
            'created' => [
                'Jadwal Posyandu Baru',
                "{$kegiatan} akan diadakan pada {$tanggalLabel}, pukul {$waktuLabel} di {$lokasi}. Yuk, catat tanggalnya!",
            ],
            'updated' => [
                'Perubahan Jadwal Posyandu',
                "Jadwal {$kegiatan} diperbarui menjadi {$tanggalLabel}, pukul {$waktuLabel} di {$lokasi}.",
            ],
            'cancelled' => [
                'Jadwal Posyandu Dibatalkan',
                "Kegiatan {$kegiatan} pada {$tanggalLabel} di {$lokasi} dibatalkan oleh Kader. Pengingat otomatis telah dihapus.",
            ],
            'reminder_h3' => [
                '3 Hari Lagi: Jadwal Posyandu',
                "Jangan lupa, {$kegiatan} di {$lokasi} pada {$tanggalLabel} ({$waktuLabel}).",
            ],
            'reminder_h1' => [
                'Besok Ada Acara Posyandu!',
                "Besok {$tanggalLabel} pukul {$waktuLabel} ada {$kegiatan} di {$lokasi}. Jangan lupa siapkan buku KMS ya!",
            ],
            'reminder_hari_h' => [
                'Hari Ini: Waktunya ke Posyandu!',
                "{$kegiatan} dimulai pukul {$waktuLabel} di {$lokasi}. Yuk, hadiri kegiatan Posyandu hari ini!",
            ],
            default => [
                'Pengingat Posyandu Prevanta',
                "{$kegiatan} pada {$tanggalLabel}, pukul {$waktuLabel} di {$lokasi}.",
            ],
        };
    }

    private function resolveStageCode(string $eventType): int
    {
        return match ($eventType) {
            'reminder_h3' => 1,
            'reminder_h1' => 2,
            'reminder_hari_h' => 3,
            default => 0,
        };
    }

    private function mapClientType(string $eventType): string
    {
        return match ($eventType) {
            'created' => 'jadwal_baru',
            'updated' => 'jadwal_diubah',
            'cancelled' => 'jadwal_cancelled',
            default => $eventType,
        };
    }
}
