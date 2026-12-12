<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_mark_all_present_updates_only_enrolled_students_in_bulk(): void
    {
        $admin = $this->createUser('admin', 'Admin', 'admin@example.test');
        $this->actingAs($admin);

        $course = Course::create([
            'code' => 'CS101',
            'name' => 'Computer Science',
            'lecturer_id' => $admin->id,
        ]);
        $session = AttendanceSession::create([
            'course_id' => $course->id,
            'title' => 'Lecture',
            'starts_at' => now(),
            'ends_at' => now()->addHour(),
        ]);
        $enrolled = $this->createUser('student', 'Enrolled Student', 'enrolled@example.test');
        $newlyMarked = $this->createUser('student', 'Newly Marked Student', 'newly-marked@example.test');
        $notEnrolled = $this->createUser('student', 'Other Student', 'other@example.test');
        $course->students()->attach([$enrolled->id, $newlyMarked->id]);

        Attendance::create([
            'session_id' => $session->id,
            'user_id' => $enrolled->id,
            'status' => 'absent',
            'method' => 'auto',
        ]);

        $this->withSession(['locale' => 'en'])
            ->get("/sessions/{$session->id}")
            ->assertOk()
            ->assertSee('Student Attendance')
            ->assertSee('Mark all present')
            ->assertSee('attendance-table', false);

        $this->post("/sessions/{$session->id}/mark-all-present")->assertRedirect();

        $this->assertDatabaseCount('attendances', 2);
        $this->assertDatabaseHas('attendances', [
            'session_id' => $session->id,
            'user_id' => $enrolled->id,
            'status' => 'present',
            'method' => 'manual',
        ]);
        $this->assertDatabaseMissing('attendances', [
            'session_id' => $session->id,
            'user_id' => $notEnrolled->id,
        ]);
        $this->assertDatabaseHas('attendances', [
            'session_id' => $session->id,
            'user_id' => $newlyMarked->id,
            'status' => 'present',
            'method' => 'manual',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'attendance_bulk_marked',
        ]);
    }

    public function test_session_duration_from_form_is_cast_before_adding_minutes(): void
    {
        $admin = $this->createUser('admin', 'Admin', 'admin@example.test');
        $this->actingAs($admin);

        $course = Course::create([
            'code' => 'CS102',
            'name' => 'Mathematics',
            'lecturer_id' => $admin->id,
        ]);

        $this->post("/courses/{$course->id}/sessions", [
            'week_number' => 1,
            'late_after' => '15',
            'lat' => null,
            'lng' => null,
            'radius' => null,
        ])->assertRedirect();

        $session = AttendanceSession::where('course_id', $course->id)->firstOrFail();
        $this->assertSame(1, $session->week_number);
        $this->assertSame('សប្តាហ៍ទី 1', $session->title);
        $this->assertSame(90, (int) $session->starts_at->diffInMinutes($session->ends_at));
    }

    public function test_course_code_is_generated_automatically(): void
    {
        $admin = $this->createUser('admin', 'Admin', 'admin@example.test');
        $lecturer = $this->createUser('lecturer', 'Lecturer', 'lecturer@example.test');
        $this->actingAs($admin);

        Course::create([
            'code' => 'IT301',
            'name' => 'Existing Course',
            'lecturer_id' => $lecturer->id,
        ]);

        $this->post('/courses', [
            'name' => 'New Course',
            'lecturer_id' => $lecturer->id,
            'room' => 'B-205',
            'faculty' => 'ព័ត៌មានវិទ្យា និងវិទ្យាសាស្ត្រ',
            'major' => 'បរិញ្ញាបត្រ ព័ត៌មានវិទ្យា ផ្នែក វិស្វកម្មសូហ្វវែ',
            'shift' => 'morning',
            'semester' => '2026-S1',
            'start_date' => '2026-12-12',
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '10:00',
            'total_weeks' => 16,
        ])->assertRedirect();

        $this->assertDatabaseHas('courses', [
            'code' => 'IT302',
            'name' => 'New Course',
        ]);
    }

    public function test_course_code_uses_selected_faculty_prefix(): void
    {
        $admin = $this->createUser('admin', 'Admin', 'course-prefix@example.test');
        $this->actingAs($admin);

        Course::create([
            'code' => 'BBA001',
            'name' => 'Existing Business Course',
            'lecturer_id' => $admin->id,
            'faculty' => 'គ្រប់គ្រងពាណិជ្ជកម្ម',
        ]);

        $this->get('/courses/next-code?faculty=គ្រប់គ្រងពាណិជ្ជកម្ម')
            ->assertOk()
            ->assertJson(['code' => 'BBA002']);
    }

    public function test_dean_can_view_course_detail_without_opening_403(): void
    {
        $lecturer = $this->createUser('lecturer', 'Lecturer', 'lecturer@example.test');
        $dean = $this->createUser('dean', 'Dean', 'dean@example.test');
        $course = Course::create([
            'code' => 'IT305',
            'name' => 'Dean Review Course',
            'lecturer_id' => $lecturer->id,
        ]);

        $this->actingAs($dean)
            ->get("/courses/{$course->id}")
            ->assertOk()
            ->assertSee('Dean Review Course');
    }

    public function test_students_can_be_enrolled_in_bulk_up_to_course_capacity(): void
    {
        $admin = $this->createUser('admin', 'Admin', 'admin@example.test');
        $this->actingAs($admin);
        $course = Course::create([
            'code' => 'IT303',
            'name' => 'Bulk Course',
            'lecturer_id' => $admin->id,
        ]);

        $studentIds = collect();
        foreach (range(1, 30) as $number) {
            $student = $this->createUser(
                'student',
                "Student {$number}",
                "bulk{$number}@example.test"
            );
            $studentIds->push($student->id);
        }

        $this->post("/courses/{$course->id}/enroll", [
            'student_ids' => $studentIds->all(),
        ])->assertRedirect();

        $this->assertSame(30, $course->students()->count());

        $extra = $this->createUser('student', 'Extra Student', 'extra@example.test');
        $this->post("/courses/{$course->id}/enroll", [
            'student_ids' => [$extra->id],
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('student_ids');
    }

    public function test_expired_session_is_closed_automatically(): void
    {
        $admin = $this->createUser('admin', 'Admin', 'admin@example.test');
        $student = $this->createUser('student', 'Student', 'expired-session@example.test');
        $this->actingAs($admin);

        $course = Course::create([
            'code' => 'IT307',
            'name' => 'Expired Session',
            'lecturer_id' => $admin->id,
        ]);
        $course->students()->attach($student->id);

        $session = AttendanceSession::create([
            'course_id' => $course->id,
            'title' => 'Expired Week',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
            'is_open' => true,
        ]);

        $this->get("/sessions/{$session->id}")
            ->assertOk()
            ->assertSee(__('បានបិទ'));

        $this->assertDatabaseHas('attendance_sessions', [
            'id' => $session->id,
            'is_open' => 0,
        ]);
        $this->assertDatabaseHas('attendances', [
            'session_id' => $session->id,
            'user_id' => $student->id,
            'status' => 'absent',
        ]);
    }

    public function test_student_candidates_are_hidden_until_search_is_used(): void
    {
        $admin = $this->createUser('admin', 'Admin', 'admin@example.test');
        $student = $this->createUser('student', 'Searchable Student', 'searchable@example.test');
        $this->actingAs($admin);

        $course = Course::create([
            'code' => 'IT304',
            'name' => 'Search Course',
            'lecturer_id' => $admin->id,
        ]);

        $this->get("/courses/{$course->id}")
            ->assertOk()
            ->assertSee(__('សូមស្វែងរកនិស្សិតមុនបន្ថែមទៅថ្នាក់'))
            ->assertDontSee($student->name);

        $this->get("/courses/{$course->id}?student_q=Searchable")
            ->assertOk()
            ->assertSee($student->name);
    }

    public function test_courses_page_renders_shift_label(): void
    {
        $admin = $this->createUser('admin', 'Admin', 'courses-page@example.test');
        $this->actingAs($admin);
        Course::create([
            'code' => 'IT309',
            'name' => 'Shift Course',
            'lecturer_id' => $admin->id,
            'faculty' => 'ព័ត៌មានវិទ្យា និងវិទ្យាសាស្ត្រ',
            'major' => 'បរិញ្ញាបត្រ ព័ត៌មានវិទ្យា ផ្នែក វិស្វកម្មសូហ្វវែ',
            'shift' => 'evening',
        ]);

        $this->get('/courses')
            ->assertOk()
            ->assertSee('Shift Course')
            ->assertSee('វេនយប់');
    }

    public function test_report_can_filter_students_by_faculty_and_major(): void
    {
        $admin = $this->createUser('admin', 'Admin', 'report-admin@example.test');
        $studentIt = User::create([
            'name' => 'IT Student',
            'email' => 'it-report@example.test',
            'role' => 'student',
            'faculty' => 'ព័ត៌មានវិទ្យា និងវិទ្យាសាស្ត្រ',
            'major' => 'បរិញ្ញាបត្រ ព័ត៌មានវិទ្យា ផ្នែក វិស្វកម្មសូហ្វវែ',
            'password' => 'password',
        ]);
        $studentLaw = User::create([
            'name' => 'Law Student',
            'email' => 'law-report@example.test',
            'role' => 'student',
            'faculty' => 'ច្បាប់',
            'major' => 'បរិញ្ញាបត្រ ច្បាប់ ផ្នែក ច្បាប់',
            'password' => 'password',
        ]);
        $this->actingAs($admin);

        $course = Course::create([
            'code' => 'IT308',
            'name' => 'Report Filter Course',
            'lecturer_id' => $admin->id,
        ]);
        $course->students()->attach([$studentIt->id, $studentLaw->id]);

        $this->get('/reports?faculty=ព័ត៌មានវិទ្យា និងវិទ្យាសាស្ត្រ&major=បរិញ្ញាបត្រ ព័ត៌មានវិទ្យា ផ្នែក វិស្វកម្មសូហ្វវែ')
            ->assertOk()
            ->assertSee('IT Student')
            ->assertDontSee('Law Student');
    }

    private function createUser(string $role, string $name, string $email): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'password' => 'password',
        ]);
    }
}
