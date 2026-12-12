<?php

namespace Database\Seeders;

use App\Models\{Attendance, AttendanceSession, Course, User};
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $pw = 'password';
        User::create(['name' => 'អ្នកគ្រប់គ្រងប្រព័ន្ធ', 'email' => 'admin@beltei.edu.kh', 'role' => 'admin', 'code' => 'ADM001', 'password' => $pw]);
        $lec = User::create(['name' => 'លោក ស៊ុន វិបុល', 'email' => 'lecturer@beltei.edu.kh', 'role' => 'lecturer', 'code' => 'LEC001', 'department' => 'Information Technology', 'password' => $pw]);
        $lec2 = User::create(['name' => 'អ្នកស្រី ចាន់ សុភា', 'email' => 'lecturer2@beltei.edu.kh', 'role' => 'lecturer', 'code' => 'LEC002', 'department' => 'Information Technology', 'password' => $pw]);
        User::create(['name' => 'កញ្ញា រតនា', 'email' => 'staff@beltei.edu.kh', 'role' => 'staff', 'code' => 'STF001', 'department' => 'Registrar', 'password' => $pw]);

        $names = ['សុខ ចាន់ដារ៉ា', 'ម៉ម ស្រីនាង', 'ហេង ពិសិដ្ឋ', 'លី សុភ័ក្ត្រ', 'ពៅ ម៉ារីនា', 'គឹម វណ្ណៈ', 'ឈួន ស្រីមុំ', 'ទេព រតនា', 'អ៊ុំ សុវណ្ណ', 'ជា ដាលីន'];
        $students = collect($names)->map(fn ($n, $i) => User::create([
            'name' => $n, 'email' => 'student'.($i + 1).'@beltei.edu.kh', 'role' => 'student',
            'code' => 'S26'.str_pad($i + 1, 3, '0', STR_PAD_LEFT), 'department' => 'Information Technology', 'password' => $pw,
        ]));

        $web = Course::create(['code' => 'IT301', 'name' => 'Web Development with Laravel', 'lecturer_id' => $lec->id, 'room' => 'B-204', 'schedule' => 'ច័ន្ទ 08:00-10:00', 'semester' => '2026-S1', 'start_date' => now()->subWeeks(5)->startOfWeek()->toDateString(), 'day_of_week' => 1, 'start_time' => '08:00', 'end_time' => '10:00', 'total_weeks' => 16]);
        $db = Course::create(['code' => 'IT205', 'name' => 'Database Systems', 'lecturer_id' => $lec2->id, 'room' => 'A-101', 'schedule' => 'ពុធ 13:00-15:00', 'semester' => '2026-S1', 'start_date' => now()->subWeeks(5)->startOfWeek()->toDateString(), 'day_of_week' => 3, 'start_time' => '13:00', 'end_time' => '15:00', 'total_weeks' => 16]);
        $web->students()->attach($students->pluck('id'));
        $db->students()->attach($students->take(7)->pluck('id'));

        // Demo history so reports are not empty
        foreach ([$web, $db] as $course) {
            foreach (range(5, 1) as $w) {
                $day = now()->subWeeks($w)->setTime(8, 0);
                $weekNumber = 6 - $w;
                $s = AttendanceSession::create(['course_id' => $course->id, 'title' => 'សប្តាហ៍ទី '.$weekNumber, 'week_number' => $weekNumber, 'starts_at' => $day, 'ends_at' => $day->copy()->addMinutes(90), 'is_open' => false]);
                foreach ($course->students as $st) {
                    $r = random_int(1, 100);
                    $status = $r <= 72 ? 'present' : ($r <= 84 ? 'late' : ($r <= 90 ? 'permission' : 'absent'));
                    Attendance::create(['session_id' => $s->id, 'user_id' => $st->id, 'status' => $status, 'method' => 'qr',
                        'checked_at' => $day->copy()->addMinutes($status === 'late' ? 20 : 3)]);
                }
            }
        }
    }
}
