<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDeviceToken extends Model
{
    public const SOUND_CHIME = 'prevanta_chime';

    public const SOUND_MELODY = 'prevanta_melody';

    public const SOUND_DEFAULT = 'default';

    public const ALLOWED_SOUNDS = [
        self::SOUND_CHIME,
        self::SOUND_MELODY,
        self::SOUND_DEFAULT,
    ];

    protected $table = 'user_device_tokens';

    protected $fillable = [
        'users_id',
        'fcm_token',
        'platform',
        'device_name',
        'preferred_sound',
        'reminder_preferences',
        'is_active',
        'last_used_at',
    ];

    protected $casts = [
        'reminder_preferences' => 'array',
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
    ];

    public static function defaultReminderPreferences(): array
    {
        return [
            'realtime' => true,
            'h3' => true,
            'h1' => true,
            'hari_h' => true,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(Users::class, 'users_id');
    }

    public function wantsEvent(string $eventType): bool
    {
        $prefs = array_merge(
            self::defaultReminderPreferences(),
            is_array($this->reminder_preferences) ? $this->reminder_preferences : []
        );

        return match ($eventType) {
            'created', 'updated', 'cancelled' => (bool) ($prefs['realtime'] ?? true),
            'reminder_h3' => (bool) ($prefs['h3'] ?? true),
            'reminder_h1' => (bool) ($prefs['h1'] ?? true),
            'reminder_hari_h' => (bool) ($prefs['hari_h'] ?? true),
            default => true,
        };
    }

    public function resolveAndroidChannelId(): string
    {
        return match ($this->preferred_sound) {
            self::SOUND_MELODY => 'prevanta_posyandu_melody_v1',
            self::SOUND_DEFAULT => 'prevanta_posyandu_default_v1',
            default => 'prevanta_posyandu_chime_v1',
        };
    }

    public function resolveAndroidSoundName(): ?string
    {
        return match ($this->preferred_sound) {
            self::SOUND_MELODY => 'prevanta_melody',
            self::SOUND_DEFAULT => null,
            default => 'prevanta_chime',
        };
    }

    public function resolveIosSoundName(): string
    {
        return match ($this->preferred_sound) {
            self::SOUND_MELODY => 'prevanta_melody.wav',
            self::SOUND_DEFAULT => 'default',
            default => 'prevanta_chime.wav',
        };
    }
}