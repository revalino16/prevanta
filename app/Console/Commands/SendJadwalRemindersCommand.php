<?php

namespace App\Console\Commands;

use App\Models\Jadwal;
use App\Services\JadwalNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SendJadwalRemindersCommand extends Command
{
    protected $signature = 'jadwal:send-reminders
        {--date= : Tanggal referensi YYYY-MM-DD (default hari ini WIB)}
        {--stage=all : Tahap pengingat: all|h3|h1|hari_h}
        {--dry-run : Simulasi tanpa benar-benar mengirim push FCM}';

    protected $description = 'Mengirim pengingat push notification acara Posyandu (H-3, H-1, Hari-H) via FCM HTTP v1';

    public function handle(JadwalNotificationService $service): int
    {
        $dateInput = $this->option('date');
        $stageOption = strtolower((string) $this->option('stage'));
        $dryRun = (bool) $this->option('dry-run');

        try {
            $referenceDate = $dateInput
                ? Carbon::createFromFormat('Y-m-d', (string) $dateInput, 'Asia/Jakarta')->startOfDay()
                : Carbon::now('Asia/Jakarta')->startOfDay();
        } catch (\Throwable) {
            $this->error('Format --date harus YYYY-MM-DD (contoh: --date=2026-12-03).');

            return self::FAILURE;
        }

        $stages = match ($stageOption) {
            'h3' => ['reminder_h3' => 3],
            'h1' => ['reminder_h1' => 1],
            'hari_h' => ['reminder_hari_h' => 0],
            'all' => [
                'reminder_h3' => 3,
                'reminder_h1' => 1,
                'reminder_hari_h' => 0,
            ],
            default => null,
        };

        if ($stages === null) {
            $this->error('Nilai --stage tidak valid. Gunakan: all, h3, h1, atau hari_h.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Menjalankan jadwal:send-reminders [tanggal=%s, stage=%s, dry-run=%s]',
            $referenceDate->toDateString(),
            $stageOption,
            $dryRun ? 'YA' : 'TIDAK'
        ));

        $triggered = 0;
        $skipped = 0;

        foreach ($stages as $eventType => $daysAhead) {
            $targetEventDate = $referenceDate->copy()->addDays($daysAhead)->toDateString();

            $jadwalList = Jadwal::whereDate('tanggal', $targetEventDate)
                ->orderBy('waktu_mulai')
                ->get();

            foreach ($jadwalList as $jadwal) {
                $ok = $service->triggerScheduledReminder($jadwal, $eventType, $referenceDate, $dryRun);
                if ($ok) {
                    $triggered++;
                    $this->line("  [+] {$eventType} -> #{$jadwal->id} {$jadwal->jenis_kegiatan} ({$targetEventDate})");
                } else {
                    $skipped++;
                    $this->line("  [-] SKIP (sudah terkirim) {$eventType} -> #{$jadwal->id} {$jadwal->jenis_kegiatan}");
                }
            }
        }

        $this->info("Selesai. Diproses: {$triggered}, Dilewati (duplikat): {$skipped}.");

        return self::SUCCESS;
    }
}