<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndCourseAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_valid_data_and_receives_default_user_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Alice Staff',
            'email' => 'alice@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('courses.index'));
        $this->assertAuthenticated();

        $user = User::where('email', 'alice@example.com')->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertNotSame('Secret123!', $user->password);
        $this->assertTrue(Hash::check('Secret123!', $user->password));
    }

    public function test_registration_validation_rejects_invalid_inputs(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $this->post('/register', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['name', 'email', 'password']);

        $this->post('/register', [
            'name' => 'Duplicate',
            'email' => 'existing@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ])->assertSessionHasErrors(['email']);

        $this->assertGuest();
    }

    public function test_user_can_login_and_session_is_regenerated(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@example.com',
            'password' => 'Password123!',
        ]);

        $this->get('/login')->assertOk();
        $initialSessionId = session()->getId();

        $response = $this->post('/login', [
            'email' => 'staff@example.com',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect(route('courses.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($initialSessionId, session()->getId());

        $this->get('/login')->assertRedirect(route('courses.index'));
    }

    public function test_invalid_login_is_rejected_with_generic_error(): void
    {
        User::factory()->create([
            'email' => 'staff@example.com',
            'password' => 'Password123!',
        ]);

        $this->post('/login', [
            'email' => 'staff@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => 'nobody@example.com',
            'password' => 'Password123!',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_unauthenticated_users_cannot_access_protected_routes(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();

        $this->get('/courses')->assertRedirect(route('login'));
        $this->get('/courses/create')->assertRedirect(route('login'));
        $this->post('/courses', [])->assertRedirect(route('login'));

        $this->get('/students')->assertRedirect(route('login'));
        $this->get('/students/create')->assertRedirect(route('login'));
        $this->post('/students', [])->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_logout_and_loses_access(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect('/');

        $this->assertGuest();
        $this->get('/courses')->assertRedirect(route('login'));
        $this->get('/students')->assertRedirect(route('login'));
    }

    public function test_creating_course_sets_owner_id_from_authenticated_user(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $response = $this->actingAs($userA)->post(route('courses.store'), [
            'user_id' => $userB->id,
            'name' => 'Laravel Security',
            'description' => 'Gates and auth',
            'duration' => 6,
            'fee' => 450,
            'difficulty' => 'Medium',
            'is_active' => 1,
        ]);

        $response->assertRedirect(route('courses.index'));

        $course = Course::where('name', 'Laravel Security')->firstOrFail();
        $this->assertSame($userA->id, $course->user_id);
    }

    public function test_owner_isolation_prevents_other_users_from_viewing_editing_or_deleting_courses(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $courseA = $userA->courses()->create([
            'name' => 'User A Course',
            'description' => 'Private to A',
            'duration' => 8,
            'fee' => 500,
            'difficulty' => 'Easy',
            'is_active' => true,
        ]);

        $courseB = $userB->courses()->create([
            'name' => 'User B Course',
            'description' => 'Private to B',
            'duration' => 4,
            'fee' => 300,
            'difficulty' => 'Hard',
            'is_active' => true,
        ]);

        $this->actingAs($userB)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('User B Course')
            ->assertDontSee('User A Course');

        $this->actingAs($userB)->get(route('courses.show', $courseA))->assertForbidden();
        $this->actingAs($userB)->get(route('courses.edit', $courseA))->assertForbidden();
        $this->actingAs($userB)->put(route('courses.update', $courseA), [
            'name' => 'Hacked',
            'duration' => 1,
            'fee' => 10,
            'difficulty' => 'Easy',
        ])->assertForbidden();
        $this->actingAs($userB)->delete(route('courses.destroy', $courseA))->assertForbidden();

        $this->assertDatabaseHas('courses', ['id' => $courseA->id, 'name' => 'User A Course']);
    }

    public function test_admin_seeder_and_admin_full_access_to_all_courses(): void
    {
        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertSame('admin', $admin->role);

        $userA = User::factory()->create();
        $courseA = $userA->courses()->create([
            'name' => 'Staff Course',
            'description' => 'Created by staff',
            'duration' => 10,
            'fee' => 750,
            'difficulty' => 'Medium',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('Staff Course');

        $this->actingAs($admin)->get(route('courses.show', $courseA))->assertOk();
        $this->actingAs($admin)->get(route('courses.edit', $courseA))->assertOk();
        $this->actingAs($admin)->put(route('courses.update', $courseA), [
            'name' => 'Admin Updated Course',
            'description' => 'Updated by admin',
            'duration' => 12,
            'fee' => 800,
            'difficulty' => 'Hard',
            'is_active' => 1,
        ])->assertRedirect(route('courses.show', $courseA));

        $this->assertDatabaseHas('courses', ['id' => $courseA->id, 'name' => 'Admin Updated Course']);

        $this->actingAs($admin)->delete(route('courses.destroy', $courseA))
            ->assertRedirect(route('courses.index'));

        $this->assertDatabaseMissing('courses', ['id' => $courseA->id]);
    }

    public function test_students_are_shared_across_all_authenticated_users(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $this->actingAs($userA)->post(route('students.store'), [
            'name' => 'Shared Student',
            'email' => 'student@example.com',
            'phone' => '9800000000',
            'address' => 'Kathmandu',
            'date_of_birth' => '2002-05-10',
        ])->assertRedirect(route('students.index'));

        $student = Student::where('email', 'student@example.com')->firstOrFail();

        session()->forget('success');

        $this->actingAs($userB)->get(route('students.index'))
            ->assertOk()
            ->assertDontSee('Shared Student');
        $this->actingAs($userB)->getJson(route('students.data'))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Shared Student']);
        $this->actingAs($userB)->get(route('students.show', $student))->assertOk();
        $this->actingAs($userB)->get(route('students.edit', $student))->assertOk();
    }
}
