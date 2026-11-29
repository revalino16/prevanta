<?php

namespace App\Jobs;

use App\Services\JadwalNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendJadwalPushJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60];

    /**
     * @param  array<string, mixed>  $payload  Snapshot DTO jadwal (bukan instance Model Eloquent)
     */
    public function __construct(
        public array $payload
    ) {}

    public function handle(JadwalNotificationService $service): void
    {
        $service->processPayload($this->payload);
    }
}