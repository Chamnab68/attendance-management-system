<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $guarded = [];
    protected $casts = [
        'start_date' => 'date',
    ];

    public const FACULTY_PREFIXES = [
        'គ្រប់គ្រងពាណិជ្ជកម្ម' => 'BBA',
        'ហិរញ្ញវត្ថុ និងធនាគារ' => 'FIN',
        'សេដ្ឋកិច្ច' => 'ECO',
        'ច្បាប់' => 'LAW',
        'អប់រំ សិល្បៈ និងមនុស្សសាស្ត្រ' => 'EDU',
        'ទេសចរណ៍ និងបដិសណ្ឋារកិច្ច' => 'TOU',
        'ព័ត៌មានវិទ្យា និងវិទ្យាសាស្ត្រ' => 'IT',
        'បច្ចេកវិទ្យាឌីជីថល និងទូរគមនាគមន៍' => 'DTE',
        'វិស្វកម្ម' => 'ENG',
        'ស្ថាបត្យកម្ម' => 'ARC',
        'ទំនាក់ទំនងអន្តរជាតិ' => 'IR',
        'អាកាសចរស៊ីវិល' => 'AVI',
    ];

    public static function nextCode(?string $faculty = null): string
    {
        $prefix = $faculty ? (self::FACULTY_PREFIXES[$faculty] ?? 'IT') : 'IT';
        $highest = 0;

        foreach (static::pluck('code') as $code) {
            if (preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/i', (string) $code, $matches)) {
                $highest = max($highest, (int) $matches[1]);
            }
        }

        return $prefix.str_pad((string) ($highest + 1), 3, '0', STR_PAD_LEFT);
    }

    public function lecturer() { return $this->belongsTo(User::class, 'lecturer_id'); }
    public function students() { return $this->belongsToMany(User::class, 'enrollments', 'course_id', 'user_id')->orderBy('name'); }
    public function sessions() { return $this->hasMany(AttendanceSession::class)->latest('starts_at'); }

    /** Attendance rate (%) for one student across closed sessions. Excused (permission) counts as attended. */
    public function rateFor(int $userId): ?int
    {
        $ids = $this->sessions()->where('is_open', false)->pluck('id');
        if ($ids->isEmpty()) return null;
        $ok = Attendance::whereIn('session_id', $ids)->where('user_id', $userId)
            ->whereIn('status', ['present', 'late', 'permission'])->count();
        return (int) round($ok / $ids->count() * 100);
    }
}
