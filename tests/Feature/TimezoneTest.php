<?php

namespace Tests\Feature;

use App\Models\StaffAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TimezoneTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_uses_cambodia_timezone(): void
    {
        $this->assertSame('Asia/Phnom_Penh', config('app.timezone'));
        $this->assertSame('Asia/Phnom_Penh', now()->timezoneName);
    }

    public function test_dean_can_access_and_record_staff_attendance(): void
    {
        $dean = User::create([
            'name' => 'Dean Member',
            'email' => 'dean-attendance@example.test',
            'role' => 'dean',
            'faculty' => 'ព័ត៌មានវិទ្យា និងវិទ្យាសាស្ត្រ',
            'password' => 'password',
        ]);

        $this->actingAs($dean)
            ->get('/staff-attendance')
            ->assertOk();

        $this->actingAs($dean)
            ->post('/staff-attendance/in')
            ->assertRedirect();

        $this->assertDatabaseHas('staff_attendances', [
            'user_id' => $dean->id,
        ]);
    }

    public function test_staff_check_in_is_saved_in_cambodia_local_time(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-11 15:25:00', 'Asia/Phnom_Penh'));

        try {
            $staff = User::create([
                'name' => 'Staff Member',
                'email' => 'staff@example.test',
                'role' => 'staff',
                'password' => 'password',
            ]);

            $this->actingAs($staff)
                ->post('/staff-attendance/in')
                ->assertRedirect();

            $attendance = StaffAttendance::where('user_id', $staff->id)->firstOrFail();
            $this->assertSame('2026-12-11', $attendance->work_date->toDateString());
            $this->assertSame('2026-12-11 15:25:00', $attendance->check_in->format('Y-m-d H:i:s'));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_legacy_staff_check_in_time_is_converted_from_utc(): void
    {
        $staff = User::create([
            'name' => 'Legacy Staff Member',
            'email' => 'legacy-staff@example.test',
            'role' => 'staff',
            'password' => 'password',
        ]);

        DB::table('staff_attendances')->insert([
            'user_id' => $staff->id,
            'work_date' => '2026-12-11',
            'check_in' => '2026-12-11 08:25:00',
        ]);

        $migration = require database_path('migrations/2026_12_11_000002_convert_stored_times_to_phnom_penh.php');
        $migration->up();

        $this->assertDatabaseHas('staff_attendances', [
            'user_id' => $staff->id,
            'check_in' => '2026-12-11 15:25:00',
        ]);
    }
}
