<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $guarded = [];
    protected $hidden = ['password', 'remember_token', 'device_hash'];
    protected $appends = ['profile_photo_url'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public const ROLES = [
        'admin' => 'អ្នកគ្រប់គ្រង',
        'dean' => 'Dean',
        'vice_dean' => 'Vice Dean',
        'lecturer' => 'សាស្ត្រាចារ្យ',
        'student' => 'និស្សិត',
        'staff' => 'បុគ្គលិក',
    ];
    public const CODE_PREFIXES = [
        'admin' => 'ADM',
        'dean' => 'DEN',
        'vice_dean' => 'VDN',
        'lecturer' => 'LEC',
        'student' => 'S26',
        'staff' => 'STF',
    ];

    public const FACULTIES = [
        'គ្រប់គ្រងពាណិជ្ជកម្ម',
        'ហិរញ្ញវត្ថុ និងធនាគារ',
        'សេដ្ឋកិច្ច',
        'ច្បាប់',
        'អប់រំ សិល្បៈ និងមនុស្សសាស្ត្រ',
        'ទេសចរណ៍ និងបដិសណ្ឋារកិច្ច',
        'ព័ត៌មានវិទ្យា និងវិទ្យាសាស្ត្រ',
        'បច្ចេកវិទ្យាឌីជីថល និងទូរគមនាគមន៍',
        'វិស្វកម្ម',
        'ស្ថាបត្យកម្ម',
        'ទំនាក់ទំនងអន្តរជាតិ',
        'អាកាសចរស៊ីវិល',
    ];

    public const MAJOR_GROUPS = [
        'គ្រប់គ្រងពាណិជ្ជកម្ម' => [
            'បរិញ្ញាបត្រ គ្រប់គ្រងពាណិជ្ជកម្ម ផ្នែក គ្រប់គ្រងទូទៅ',
            'បរិញ្ញាបត្រ គ្រប់គ្រងពាណិជ្ជកម្ម ផ្នែក ពាណិជ្ជកម្មអន្តរជាតិ',
            'បរិញ្ញាបត្រ គ្រប់គ្រងពាណិជ្ជកម្ម ផ្នែក សហគ្រិនភាព និងនវានុវត្តន៍',
            'បរិញ្ញាបត្រ គ្រប់គ្រងពាណិជ្ជកម្ម ផ្នែក គណនេយ្យ',
            'បរិញ្ញាបត្រ គ្រប់គ្រងពាណិជ្ជកម្ម ផ្នែក ទីផ្សារ',
        ],
        'ហិរញ្ញវត្ថុ និងធនាគារ' => [
            'បរិញ្ញាបត្រ ហិរញ្ញវត្ថុ និងធនាគារ ផ្នែក ហិរញ្ញវត្ថុ និងធនាគារ',
            'បរិញ្ញាបត្រ ហិរញ្ញវត្ថុ និងធនាគារ ផ្នែក ធនាគារអន្តរជាតិ',
            'បរិញ្ញាបត្រ ហិរញ្ញវត្ថុ និងធនាគារ ផ្នែក បច្ចេកវិទ្យាហិរញ្ញវត្ថុ',
        ],
        'សេដ្ឋកិច្ច' => [
            'បរិញ្ញាបត្រ សេដ្ឋកិច្ច',
            'បរិញ្ញាបត្រ អភិវឌ្ឍន៍សេដ្ឋកិច្ច',
            'បរិញ្ញាបត្រ សេដ្ឋកិច្ចអន្តរជាតិ',
            'បរិញ្ញាបត្រ សេដ្ឋកិច្ចឌីជីថល',
        ],
        'ច្បាប់' => [
            'បរិញ្ញាបត្រ ច្បាប់ ផ្នែក ច្បាប់',
            'បរិញ្ញាបត្រ ច្បាប់ ផ្នែក ច្បាប់ឯកជន',
            'បរិញ្ញាបត្រ ច្បាប់ ផ្នែក ច្បាប់អន្តរជាតិ',
            'បរិញ្ញាបត្រ ច្បាប់ ផ្នែក រដ្ឋបាលសាធារណៈ',
        ],
        'អប់រំ សិល្បៈ និងមនុស្សសាស្ត្រ' => [
            'បរិញ្ញាបត្រ អប់រំ ផ្នែក រដ្ឋបាលអប់រំ និងភាពជាអ្នកដឹកនាំ',
            'បរិញ្ញាបត្រ អប់រំ ផ្នែក បង្រៀនភាសាអង់គ្លេស',
            'បរិញ្ញាបត្រ អប់រំ ផ្នែក សាគមនាគមន៍អប់រំ',
            'បរិញ្ញាបត្រ អប់រំ ផ្នែក អក្សរសាស្ត្រខ្មែរ',
            'បរិញ្ញាបត្រ អប់រំ ផ្នែក គណិតវិទ្យា',
            'បរិញ្ញាបត្រ អប់រំ ផ្នែក រូបវិទ្យា',
            'បរិញ្ញាបត្រ អប់រំ ផ្នែក គីមីវិទ្យា',
        ],
        'ទេសចរណ៍ និងបដិសណ្ឋារកិច្ច' => [
            'បរិញ្ញាបត្រ ទេសចរណ៍ និងបដិសណ្ឋារកិច្ច ផ្នែក គ្រប់គ្រងទេសចរណ៍',
            'បរិញ្ញាបត្រ ទេសចរណ៍ និងបដិសណ្ឋារកិច្ច ផ្នែក គ្រប់គ្រងសណ្ឋាគារ',
            'បរិញ្ញាបត្រ ទេសចរណ៍ និងបដិសណ្ឋារកិច្ច ផ្នែក គ្រប់គ្រងបដិសណ្ឋារកិច្ច',
        ],
        'ព័ត៌មានវិទ្យា និងវិទ្យាសាស្ត្រ' => [
            'បរិញ្ញាបត្រ ព័ត៌មានវិទ្យា ផ្នែក វិស្វកម្មសូហ្វវែ',
            'បរិញ្ញាបត្រ ព័ត៌មានវិទ្យា ផ្នែក បណ្តាញកុំព្យូទ័រ និងសុវត្ថិភាពបច្ចេកវិទ្យាព័ត៌មាន',
            'បរិញ្ញាបត្រ ព័ត៌មានវិទ្យា ផ្នែក រចនាពហុប្រព័ន្ធផ្សព្វផ្សាយ',
        ],
        'បច្ចេកវិទ្យាឌីជីថល និងទូរគមនាគមន៍' => [
            'បរិញ្ញាបត្រ វិទ្យាសាស្ត្រ ផ្នែក បច្ចេកវិទ្យាឌីជីថល',
            'បរិញ្ញាបត្រ វិទ្យាសាស្ត្រ ផ្នែក ទំនាក់ទំនងឌីជីថល និងប្រព័ន្ធផ្សព្វផ្សាយ',
            'បរិញ្ញាបត្រ វិទ្យាសាស្ត្រ ផ្នែក វិស្វកម្មអេឡិចត្រូនិក និងទូរគមនាគមន៍',
        ],
        'វិស្វកម្ម' => [
            'បរិញ្ញាបត្រ វិស្វកម្ម ផ្នែក វិស្វកម្មសំណង់ស៊ីវិល',
            'បរិញ្ញាបត្រ គ្រប់គ្រងវិស្វកម្មសំណង់',
        ],
        'ស្ថាបត្យកម្ម' => [
            'បរិញ្ញាបត្រ ស្ថាបត្យកម្ម ផ្នែក ស្ថាបត្យកម្ម និងនគរូបនីយកម្ម',
            'បរិញ្ញាបត្រ ស្ថាបត្យកម្ម ផ្នែក ស្ថាបត្យកម្មក្នុងអគារ',
        ],
        'ទំនាក់ទំនងអន្តរជាតិ' => [
            'បរិញ្ញាបត្រ ទំនាក់ទំនងអន្តរជាតិ',
            'បរិញ្ញាបត្រ ការទូត',
            'បរិញ្ញាបត្រ កិច្ចការអន្តរជាតិ និងការចរចា',
        ],
        'អាកាសចរស៊ីវិល' => [
            'បរិញ្ញាបត្រ អាកាសចរ ផ្នែក គ្រប់គ្រងក្រុមហ៊ុនអាកាសចរណ៍ និងអាកាសយានដ្ឋាន',
            'បរិញ្ញាបត្រ អាកាសចរ ផ្នែក គ្រប់គ្រងផ្នែកវិស័យអាកាសចរណ៍',
            'បរិញ្ញាបត្រ អាកាសចរណ៍ ផ្នែក វិស្វកម្មថែទាំយន្តហោះ',
        ],
    ];

    public static function nextCodeForRole(string $role): string
    {
        $prefix = self::CODE_PREFIXES[$role] ?? strtoupper(substr($role, 0, 3));
        $prefixCodes = static::where('role', $role)
            ->whereNotNull('code')
            ->where('code', 'like', $prefix.'%')
            ->pluck('code');

        $highest = 0;
        foreach ($prefixCodes as $code) {
            if (preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', (string) $code, $matches)) {
                $highest = max($highest, (int) $matches[1]);
            }
        }

        return $prefix.str_pad((string) ($highest + 1), 3, '0', STR_PAD_LEFT);
    }

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isDean(): bool { return $this->role === 'dean'; }
    public function isViceDean(): bool { return $this->role === 'vice_dean'; }
    public function isLecturer(): bool { return $this->role === 'lecturer'; }
    public function isStudent(): bool { return $this->role === 'student'; }
    public function roleLabel(): string { return __('roles.'.$this->role); }
    public function initials(): string { return mb_substr($this->name, 0, 1); }
    public function getProfilePhotoUrlAttribute(): ?string
    {
        if (!$this->profile_photo) return null;
        $version = $this->updated_at?->timestamp ?? time();
        return asset('storage/'.$this->profile_photo).'?v='.$version;
    }

    public function taught() { return $this->hasMany(Course::class, 'lecturer_id'); }
    public function enrolled() { return $this->belongsToMany(Course::class, 'enrollments', 'user_id', 'course_id'); }
    public function attendances() { return $this->hasMany(Attendance::class); }
}
