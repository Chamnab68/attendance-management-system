<?php

namespace Tests\Feature;

use App\Models\AttendanceSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentApiCheckInTest extends TestCase
{
    use RefreshDatabase;

    private function studentAndCourse(bool $enrolled = true): array
    {
        $lecturer = User::create(['name' => 'Lecturer', 'email' => 'lecturer.api@example.test', 'role' => 'lecturer', 'password' => 'password']);
        $student = User::create(['name' => 'Student', 'email' => 'student.api@example.test', 'role' => 'student', 'password' => 'password']);
        $course = Course::create(['code' => 'API101', 'name' => 'API Course', 'lecturer_id' => $lecturer->id]);
        if ($enrolled) $course->students()->attach($student->id);
        return [$student, $course];
    }

    private function openSession(Course $course, array $values = []): AttendanceSession
    {
        return AttendanceSession::create(array_merge([
            'course_id' => $course->id,
            'title' => 'Week 1',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
            'late_after' => 15,
            'is_open' => true,
        ], $values));
    }

    public function test_student_can_login_and_receive_token(): void
    {
        User::create(['name' => 'Student', 'email' => 'login.api@example.test', 'role' => 'student', 'password' => 'password']);

        $this->postJson('/api/v1/auth/login', ['email' => 'login.api@example.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['token', 'user']);
    }

    public function test_valid_check_in_succeeds_and_binds_device(): void
    {
        [$student, $course] = $this->studentAndCourse();
        $session = $this->openSession($course);
        Sanctum::actingAs($student);

        $this->postJson('/api/v1/scan/check-in', [
            'session_id' => $session->id,
            'code' => $session->currentCode(),
            'fp' => 'test-fingerprint',
        ])->assertCreated()->assertJson(['status' => 'present']);

        $this->assertNotNull($student->fresh()->device_hash);
        $this->assertDatabaseHas('attendances', ['session_id' => $session->id, 'user_id' => $student->id, 'status' => 'present']);
    }

    public function test_expired_code_is_rejected(): void
    {
        [$student, $course] = $this->studentAndCourse();
        $session = $this->openSession($course);
        Sanctum::actingAs($student);

        $this->postJson('/api/v1/scan/check-in', [
            'session_id' => $session->id,
            'code' => '000000',
            'fp' => 'test-fingerprint',
        ])->assertStatus(422)->assertJson(['message' => __('កូដមិនត្រឹមត្រូវ ឬផុតកំណត់ សូមស្កែនម្តងទៀត')]);
    }

    public function test_unenrolled_student_is_rejected(): void
    {
        [$student, $course] = $this->studentAndCourse(false);
        $session = $this->openSession($course);
        Sanctum::actingAs($student);

        $this->postJson('/api/v1/scan/check-in', [
            'session_id' => $session->id,
            'code' => $session->currentCode(),
            'fp' => 'test-fingerprint',
        ])->assertStatus(422)->assertJsonValidationErrors('code');
    }

    public function test_wrong_device_is_rejected_and_audited(): void
    {
        [$student, $course] = $this->studentAndCourse();
        $student->update(['device_hash' => hash('sha256', 'other|'.request()->userAgent())]);
        $session = $this->openSession($course);
        Sanctum::actingAs($student);

        $this->postJson('/api/v1/scan/check-in', [
            'session_id' => $session->id,
            'code' => $session->currentCode(),
            'fp' => 'test-fingerprint',
        ])->assertStatus(422);

        $this->assertDatabaseHas('audit_logs', ['action' => 'proxy_suspect_device']);
    }

    public function test_outside_geofence_is_rejected(): void
    {
        [$student, $course] = $this->studentAndCourse();
        $session = $this->openSession($course, ['lat' => 11.5564, 'lng' => 104.9282, 'radius' => 100]);
        Sanctum::actingAs($student);

        $this->postJson('/api/v1/scan/check-in', [
            'session_id' => $session->id,
            'code' => $session->currentCode(),
            'lat' => 0,
            'lng' => 0,
            'fp' => 'test-fingerprint',
        ])->assertStatus(422)->assertJsonStructure(['message', 'errors']);
    }

    public function test_student_can_upload_and_remove_profile_photo(): void
    {
        Storage::fake('public');
        [$student] = $this->studentAndCourse();
        Sanctum::actingAs($student);

        $this->withHeader('Accept', 'application/json')->post('/api/v1/profile/photo', [
            'photo' => UploadedFile::fake()->image('profile.jpg', 300, 300),
        ])->assertOk()->assertJsonStructure(['message', 'user']);

        $photo = $student->fresh()->profile_photo;
        $this->assertNotNull($photo);
        Storage::disk('public')->assertExists($photo);

        $this->deleteJson('/api/v1/profile/photo')
            ->assertOk()
            ->assertJsonStructure(['message', 'user']);

        $this->assertNull($student->fresh()->profile_photo);
    }
}
