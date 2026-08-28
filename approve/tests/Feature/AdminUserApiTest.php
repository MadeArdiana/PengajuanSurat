<?php

namespace Tests\Feature;

use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminUserApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function actingAsAdmin(): User
    {
        $admin = $this->admin();
        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_admin_can_list_users(): void
    {
        User::factory()->create(['role' => 'user']);
        User::factory()->create(['role' => 'atasan']);
        User::factory()->create(['role' => 'direktur']);

        $this->actingAsAdmin();

        $this->getJson('/api/v1/admin/users')
            ->assertOk()
            ->assertJsonCount(4, 'users')
            ->assertJsonStructure(['users' => [
                ['id', 'name', 'username', 'email', 'role'],
            ]]);
    }

    public function test_non_admin_cannot_access_user_routes(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/users')->assertForbidden();
    }

    public function test_admin_can_create_user_with_each_role(): void
    {
        $this->actingAsAdmin();

        foreach (['user', 'atasan', 'direktur', 'admin'] as $role) {
            $this->postJson('/api/v1/admin/users', [
                'name' => 'Orang '.$role,
                'username' => 'user_'.$role,
                'email' => 'person_'.$role.'@approve.test',
                'role' => $role,
                'password' => 'password',
            ])->assertCreated()
                ->assertJsonFragment(['role' => $role]);

            $this->assertDatabaseHas('users', [
                'username' => 'user_'.$role,
                'role' => $role,
            ]);
        }
    }

    public function test_store_requires_valid_role_and_unique_email(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Tanpa Role',
            'username' => 'no_role',
            'email' => 'norole@approve.test',
            'role' => 'bos',
            'password' => 'password',
        ])->assertUnprocessable();

        User::factory()->create(['role' => 'user', 'email' => 'dup@approve.test']);

        $this->postJson('/api/v1/admin/users', [
            'name' => 'Duplikat',
            'username' => 'dup',
            'email' => 'dup@approve.test',
            'role' => 'user',
            'password' => 'password',
        ])->assertUnprocessable();
    }

    public function test_admin_can_update_user_without_changing_password(): void
    {
        $admin = $this->actingAsAdmin();
        $target = User::factory()->create(['role' => 'atasan', 'email' => 'atasan@approve.test']);

        $this->putJson('/api/v1/admin/users/'.$target->id, [
            'name' => 'Atasan Baru',
            'username' => 'atasan_baru',
            'email' => 'atasan@approve.test',
            'role' => 'direktur',
        ])->assertOk()
            ->assertJsonFragment(['name' => 'Atasan Baru', 'role' => 'direktur']);

        $this->assertSame('direktur', $target->fresh()->role);
    }

    public function test_admin_cannot_change_own_role_or_email(): void
    {
        $admin = $this->actingAsAdmin();

        $this->putJson('/api/v1/admin/users/'.$admin->id, [
            'name' => $admin->name,
            'username' => $admin->username,
            'email' => 'ganti@approve.test',
            'role' => 'user',
        ])->assertUnprocessable();

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = $this->actingAsAdmin();

        $this->deleteJson('/api/v1/admin/users/'.$admin->id)->assertUnprocessable();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_delete_clean_account(): void
    {
        $this->actingAsAdmin();
        $target = User::factory()->create(['role' => 'user', 'email' => 'hapus@approve.test']);

        $this->deleteJson('/api/v1/admin/users/'.$target->id)->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_admin_cannot_delete_account_with_history(): void
    {
        $this->actingAsAdmin();
        $owner = User::factory()->create(['role' => 'user', 'email' => 'owner@approve.test']);
        Pengajuan::create(['user_id' => $owner->id, 'status' => 'pending']);

        $this->deleteJson('/api/v1/admin/users/'.$owner->id)->assertUnprocessable();

        $this->assertDatabaseHas('users', ['id' => $owner->id]);
    }
}
