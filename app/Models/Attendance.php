<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $guarded = [];
    protected $casts = ['checked_at' => 'datetime'];

    public const STATUS = ['present' => 'វត្តមាន', 'late' => 'យឺត', 'permission' => 'ច្បាប់', 'absent' => 'អវត្តមាន'];

    public function user() { return $this->belongsTo(User::class); }
    public function session() { return $this->belongsTo(AttendanceSession::class, 'session_id'); }
    public function label(): string { return __(self::STATUS[$this->status] ?? $this->status); }
}
