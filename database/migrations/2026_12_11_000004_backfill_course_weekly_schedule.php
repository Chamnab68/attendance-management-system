<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $days = [
            'អាទិត្យ' => 0,
            'ចន្ទ' => 1,
            'អង្គារ' => 2,
            'ពុធ' => 3,
            'ព្រហស្បតិ៍' => 4,
            'សុក្រ' => 5,
            'សៅរ៍' => 6,
        ];

        foreach (DB::table('courses')->whereNull('day_of_week')->get(['id', 'schedule']) as $course) {
            $day = null;
            foreach ($days as $label => $number) {
                if (str_contains((string) $course->schedule, $label)) {
                    $day = $number;
                    break;
                }
            }

            if (!preg_match('/([01]?\d|2[0-3]):([0-5]\d)\s*[-–]\s*([01]?\d|2[0-3]):([0-5]\d)/u', (string) $course->schedule, $time)) {
                continue;
            }

            DB::table('courses')->where('id', $course->id)->update([
                'day_of_week' => $day,
                'start_time' => $time[1].':'.$time[2],
                'end_time' => $time[3].':'.$time[4],
                'start_date' => $day === null ? null : now()->toDateString(),
            ]);
        }
    }

    public function down(): void {}
};
