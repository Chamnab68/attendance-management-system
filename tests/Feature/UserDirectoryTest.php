<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_list_is_not_queried_until_a_role_is_selected(): void
    {
        $this->actingAs($this->createUser('admin', 'Admin', 'admin@example.test'));
        $this->withSession(['locale' => 'en']);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->get('/users');
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $userQueries = array_filter($queries, fn (array $query) => str_contains(strtolower($query['query']), ' from "users"'));

        $response->assertOk()->assertSee('Select a role to load user accounts');
        $this->assertCount(0, $userQueries);
    }

    public function test_selected_role_results_are_paged(): void
    {
        $this->actingAs($this->createUser('admin', 'Admin', 'admin@example.test'));

        for ($i = 1; $i <= 21; $i++) {
            $number = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $this->createUser('student', "Student {$number}", "student{$i}@example.test");
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->get('/users?role=student');
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        $userQuery = collect($queries)->first(fn (array $query) => str_contains(strtolower($query['query']), ' from "users"'));

        $response
            ->assertOk()
            ->assertSee('Student 01')
            ->assertSee('Student 20')
            ->assertDontSee('Student 21');
        $this->assertNotNull($userQuery);
        $this->assertStringContainsString('limit 21', strtolower($userQuery['query']));
    }

    public function test_user_code_is_generated_from_selected_role(): void
    {
        $admin = $this->createUser('admin', 'Admin', 'admin@example.test');
        User::create([
            'name' => 'Lecturer One',
            'email' => 'lecturer1@example.test',
            'role' => 'lecturer',
            'code' => 'LEC001',
            'password' => 'password',
        ]);
        $this->actingAs($admin);

        $this->post('/users', [
            'name' => 'Lecturer Two',
            'email' => 'lecturer2@example.test',
            'role' => 'lecturer',
            'department' => 'IT',
            'password' => 'password',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'lecturer2@example.test',
            'role' => 'lecturer',
            'code' => 'LEC002',
        ]);

        $this->get('/users/next-code/student')
            ->assertOk()
            ->assertJson(['code' => 'S26001']);
    }

    public function test_dean_can_be_assigned_faculty_and_major(): void
    {
        $admin = $this->createUser('admin', 'Admin', 'admin@example.test');
        $this->actingAs($admin);

        $this->post('/users', [
            'name' => 'Dean of IT',
            'email' => 'dean.it@example.test',
            'role' => 'dean',
            'faculty' => 'ព័ត៌មានវិទ្យា និងវិទ្យាសាស្ត្រ',
            'major' => 'បរិញ្ញាបត្រ ព័ត៌មានវិទ្យា ផ្នែក វិស្វកម្មសូហ្វវែ',
            'password' => 'password',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'dean.it@example.test',
            'role' => 'dean',
            'code' => 'DEN001',
            'faculty' => 'ព័ត៌មានវិទ្យា និងវិទ្យាសាស្ត្រ',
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
