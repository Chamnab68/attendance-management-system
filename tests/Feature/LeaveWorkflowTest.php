<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_leave_over_two_days_is_escalated_and_dean_cannot_review_it(): void
    {
        $lecturer = $this->createUser('lecturer', 'Lecturer', 'lecturer.leave@example.test');
        $dean = $this->createUser('dean', 'Dean', 'dean.leave@example.test');
        $course = Course::create([
            'code' => 'IT306',
            'name' => 'Leave Course',
            'lecturer_id' => $lecturer->id,
        ]);

        $this->actingAs($lecturer)->post('/leaves', [
            'course_id' => $course->id,
            'date_from' => '2026-12-10',
            'date_to' => '2026-12-12',
            'reason' => 'Family matters',
        ])->assertRedirect();

        $leave = LeaveRequest::firstOrFail();
        $this->assertSame('pending_admin', $leave->status);

        $this->actingAs($dean)
            ->post("/leaves/{$leave->id}/review", ['decision' => 'approved'])
            ->assertForbidden();
    }

    public function test_dean_can_review_leave_up_to_two_days(): void
    {
        $lecturer = $this->createUser('lecturer', 'Lecturer', 'lecturer.two@example.test');
        $dean = $this->createUser('dean', 'Dean', 'dean.two@example.test');

        $leave = LeaveRequest::create([
            'user_id' => $lecturer->id,
            'course_id' => null,
            'date_from' => '2026-12-10',
            'date_to' => '2026-12-11',
            'reason' => 'Personal',
            'status' => 'pending',
        ]);

        $this->actingAs($dean)
            ->post("/leaves/{$leave->id}/review", ['decision' => 'approved'])
            ->assertRedirect();

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'approved',
            'reviewed_by' => $dean->id,
        ]);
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
