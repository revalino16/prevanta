<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Jadwal extends Model
{
    use SoftDeletes;

    public const DEFAULT_LOKASI = 'Posyandu Jambu 77';

    protected $table = 'jadwal';

    public $timestamps = false;

    protected $fillable = [
        'users_id',
        'jenis_kegiatan',
        'tanggal',
        'waktu_mulai',
        'waktu_selesai',
        'lokasi',
        'keterangan',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'deleted_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(Users::class, 'users_id');
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(JadwalNotificationLog::class, 'jadwal_id');
    }

    /**
     * Format jam tampilan: "08.00 - 11.30 WIB" (fallback aman bila kolom kosong).
     */
    public function getWaktuLabelAttribute(): string
    {
        $mulai = $this->formatTimeDot($this->waktu_mulai) ?? '08.00';
        $selesai = $this->formatTimeDot($this->waktu_selesai);

        if ($selesai !== null) {
            return "{$mulai} - {$selesai} WIB";
        }

        return "{$mulai} WIB - Selesai";
    }

    public function getWaktuMulaiShortAttribute(): string
    {
        if (! $this->waktu_mulai) {
            return '08:00';
        }

        try {
            return Carbon::parse($this->waktu_mulai)->format('H:i');
        } catch (\Throwable) {
            return substr((string) $this->waktu_mulai, 0, 5);
        }
    }

    public function getWaktuSelesaiShortAttribute(): ?string
    {
        if (! $this->waktu_selesai) {
            return '11:30';
        }

        try {
            return Carbon::parse($this->waktu_selesai)->format('H:i');
        } catch (\Throwable) {
            return substr((string) $this->waktu_selesai, 0, 5);
        }
    }

    private function formatTimeDot(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        try {
            return Carbon::parse($raw)->format('H.i');
        } catch (\Throwable) {
            return str_replace(':', '.', substr(trim($raw), 0, 5));
        }
    }
}
