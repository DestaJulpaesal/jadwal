<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_global_category_preserves_tasks_owned_by_different_users(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::query()->create(['name' => 'Rutin', 'color' => '#2563EB']);
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();

        $firstTask = $firstUser->tasks()->create([
            'category_id' => $category->id,
            'title' => 'Tugas pengguna pertama',
        ]);
        $secondTask = $secondUser->tasks()->create([
            'category_id' => $category->id,
            'title' => 'Tugas pengguna kedua',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee(__('ui.category.usage_count', ['count' => 2]))
            ->assertDontSee(__('ui.confirmations.category_delete_message', ['name' => 'Rutin', 'count' => 2]))
            ->assertSee('Hapus kategori');

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect()
            ->assertSessionHas('feedback.message', __('ui.feedback.category_deleted_with_items', ['count' => 2]))
            ->assertSessionHas('feedback.action.url', route('admin.categories.restore', $category->id));

        $this->assertDatabaseHas('tasks', [
            'id' => $firstTask->id,
            'user_id' => $firstUser->id,
            'category_id' => $category->id,
        ]);
        $this->assertDatabaseHas('tasks', [
            'id' => $secondTask->id,
            'user_id' => $secondUser->id,
            'category_id' => $category->id,
        ]);
        $this->assertSoftDeleted('categories', ['id' => $category->id]);

        $this->post(route('admin.categories.restore', $category->id))
            ->assertRedirect()
            ->assertSessionHas('feedback.message', __('ui.feedback.record_restored'));
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'deleted_at' => null]);
    }

    public function test_creating_a_deleted_global_category_with_the_same_name_restores_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::query()->create(['name' => 'Rutin', 'color' => '#2563EB']);
        $category->delete();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), ['name' => 'Rutin', 'color' => '#16A34A'])
            ->assertRedirect()
            ->assertSessionHas('feedback.message', __('ui.feedback.record_restored'));

        $this->assertSame(1, Category::withTrashed()->where('name', 'Rutin')->count());
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'color' => '#16A34A',
            'deleted_at' => null,
        ]);
    }
}
