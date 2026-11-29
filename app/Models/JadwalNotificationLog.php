<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalNotificationLog extends Model
{
    protected $table = 'jadwal_notification_logs';

    protected $fillable = [
        'jadwal_id',
        'event_type',
        'scheduled_for_date',
        'sent_count',
        'failed_count',
        'sent_at',
    ];

    protected $casts = [
        'scheduled_for_date' => 'date',
        'sent_count' => 'integer',
        'failed_count' => 'integer',
        'sent_at' => 'datetime',
    ];

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_id')->withTrashed();
    }
}