<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchAndPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_users_cannot_access_search_or_data_endpoints(): void
    {
        $this->get(route('courses.search'))->assertRedirect(route('login'));
        $this->get(route('students.data'))->assertRedirect(route('login'));
    }

    public function test_course_page_includes_search_elements_and_csrf_meta(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('name="csrf-token"', false)
            ->assertSee('id="course-search"', false)
            ->assertSee('id="course-results"', false);
    }

    public function test_normal_user_only_searches_own_courses_and_can_clear_search(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $userA->courses()->create([
            'name' => 'Laravel Fundamentals',
            'description' => 'Intro',
            'duration' => 6,
            'fee' => 300,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        $userA->courses()->create([
            'name' => 'React Basics',
            'description' => 'Frontend',
            'duration' => 4,
            'fee' => 250,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        $userB->courses()->create([
            'name' => 'Laravel Security',
            'description' => 'Private to B',
            'duration' => 8,
            'fee' => 500,
            'difficulty' => 'Hard',
            'is_active' => true,
        ]);

        $this->actingAs($userA)
            ->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'Laravel Fundamentals'])
            ->assertJsonMissing(['name' => 'Laravel Security'])
            ->assertJsonMissing(['name' => 'React Basics']);

        $this->actingAs($userA)
            ->getJson(route('courses.search', ['search' => '']))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['name' => 'Laravel Fundamentals'])
            ->assertJsonFragment(['name' => 'React Basics'])
            ->assertJsonMissing(['name' => 'Laravel Security']);
    }

    public function test_admin_can_search_all_users_courses(): void
    {
        $admin = User::factory()->admin()->create();
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $userA->courses()->create([
            'name' => 'Laravel APIs',
            'duration' => 5,
            'fee' => 400,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);

        $userB->courses()->create([
            'name' => 'Laravel Testing',
            'duration' => 5,
            'fee' => 450,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['name' => 'Laravel APIs'])
            ->assertJsonFragment(['name' => 'Laravel Testing']);
    }

    public function test_students_index_loads_empty_table_shell_without_student_records(): void
    {
        $user = User::factory()->create();

        Student::create([
            'name' => 'Hidden Initial Student',
            'email' => 'hidden@example.com',
            'phone' => '9800000001',
        ]);

        $this->actingAs($user)
            ->get(route('students.index'))
            ->assertOk()
            ->assertDontSee('Hidden Initial Student')
            ->assertSee('id="student-search"', false)
            ->assertSee('id="student-table-body"', false)
            ->assertSee('id="student-previous"', false)
            ->assertSee('id="student-page"', false)
            ->assertSee('id="student-next"', false);
    }

    public function test_students_data_paginates_and_filters_correctly(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 14; $i++) {
            Student::create([
                'name' => "Student {$i}",
                'email' => "student{$i}@example.com",
                'phone' => '98000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]);
        }

        Student::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'phone' => '9811111111',
        ]);

        $this->actingAs($user)
            ->getJson(route('students.data', ['page' => 1]))
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(10, 'students');

        $this->actingAs($user)
            ->getJson(route('students.data', ['page' => 2]))
            ->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonCount(5, 'students');

        $this->actingAs($user)
            ->getJson(route('students.data', ['search' => 'John', 'page' => 1]))
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1)
            ->assertJsonCount(1, 'students')
            ->assertJsonFragment(['name' => 'John Doe']);

        $this->actingAs($user)
            ->getJson(route('students.data', ['search' => 'DoesNotExist', 'page' => 1]))
            ->assertOk()
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1)
            ->assertJsonCount(0, 'students');
    }
}
