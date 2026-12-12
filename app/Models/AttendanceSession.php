<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceSession extends Model
{
    protected $guarded = [];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_open' => 'boolean'];

    public function course() { return $this->belongsTo(Course::class); }
    public function attendances() { return $this->hasMany(Attendance::class, 'session_id'); }

    public static function step(): int { return (int) config('attendance.code_step', 30); }
    public function slot(): int { return intdiv(time(), self::step()); }

    /** 6-digit code derived from app key + session + time slot: cannot be guessed or reused after it rotates. */
    public function codeFor(int $slot): string
    {
        $h = hash_hmac('sha256', $this->id.'|'.$slot, config('app.key'));
        return str_pad((string) (hexdec(substr($h, 0, 8)) % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public function currentCode(): string { return $this->codeFor($this->slot()); }
    public function secondsLeft(): int { return self::step() - (time() % self::step()); }

    /** Accepts the current and the previous slot to tolerate network delay. */
    public function validCode(?string $code): bool
    {
        if (!$code) return false;
        foreach ([$this->slot(), $this->slot() - 1] as $s) {
            if (hash_equals($this->codeFor($s), trim($code))) return true;
        }
        return false;
    }

    public function acceptsNow(): bool
    {
        return $this->is_open && now()->between($this->starts_at, $this->ends_at);
    }
}
