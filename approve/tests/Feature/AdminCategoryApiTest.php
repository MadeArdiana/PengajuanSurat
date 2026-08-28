<?php

namespace Tests\Feature;

use App\Models\App;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminCategoryApiTest extends TestCase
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

    public function test_admin_can_list_categories(): void
    {
        Category::create(['name' => 'Keuangan']);
        Category::create(['name' => 'SDM']);

        $this->actingAsAdmin();

        $this->getJson('/api/v1/admin/categories')
            ->assertOk()
            ->assertJsonCount(2, 'categories')
            ->assertJsonStructure(['categories' => [
                ['id', 'name', 'description', 'apps_count'],
            ]]);
    }

    public function test_non_admin_cannot_access_category_routes(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/categories')->assertForbidden();
    }

    public function test_admin_can_create_category(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/v1/admin/categories', [
            'name' => 'Operasional',
            'description' => 'Aplikasi operasional harian',
        ])->assertCreated()
            ->assertJsonFragment(['name' => 'Operasional']);

        $this->assertDatabaseHas('categories', ['name' => 'Operasional']);
    }

    public function test_store_requires_unique_name(): void
    {
        $this->actingAsAdmin();
        Category::create(['name' => 'Dup']);

        $this->postJson('/api/v1/admin/categories', ['name' => 'Dup'])->assertUnprocessable();
    }

    public function test_admin_can_update_category(): void
    {
        $this->actingAsAdmin();
        $category = Category::create(['name' => 'Lama']);

        $this->putJson('/api/v1/admin/categories/'.$category->id, [
            'name' => 'Baru',
        ])->assertOk();

        $this->assertSame('Baru', $category->fresh()->name);
    }

    public function test_admin_can_delete_empty_category(): void
    {
        $this->actingAsAdmin();
        $category = Category::create(['name' => 'Kosong']);

        $this->deleteJson('/api/v1/admin/categories/'.$category->id)->assertOk();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_admin_cannot_delete_category_with_apps(): void
    {
        $this->actingAsAdmin();
        $category = Category::create(['name' => 'Terisi']);
        App::create(['category_id' => $category->id, 'name' => 'Aplikasi']);

        $this->deleteJson('/api/v1/admin/categories/'.$category->id)->assertUnprocessable();

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_app_store_requires_valid_category(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/v1/admin/apps', [
            'category_id' => 999,
            'name' => 'Tanpa Kategori Valid',
        ])->assertUnprocessable();

        $this->postJson('/api/v1/admin/apps', [
            'name' => 'Tanpa Kategori',
        ])->assertUnprocessable();
    }
}
