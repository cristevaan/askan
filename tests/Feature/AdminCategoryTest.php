<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_are_forbidden_from_all_admin_category_routes(): void
    {
        $customer = User::factory()->create();
        $category = Category::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.categories.index'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->post(route('admin.categories.store'), ['name' => 'Baru'])
            ->assertForbidden();

        $this->actingAs($customer)
            ->patch(route('admin.categories.update', $category), ['name' => 'Ubah'])
            ->assertForbidden();

        $this->actingAs($customer)
            ->patch(route('admin.categories.toggle', $category))
            ->assertForbidden();

        $this->actingAs($customer)
            ->delete(route('admin.categories.destroy', $category))
            ->assertForbidden();
    }

    public function test_admin_can_list_create_and_auto_generate_slug_for_categories(): void
    {
        $admin = User::factory()->admin()->create();
        $second = Category::factory()->create(['name' => 'Zebra', 'sort_order' => 2]);
        $first = Category::factory()->create(['name' => 'Alpha', 'sort_order' => 1]);

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Kategori')
            ->assertSeeInOrder([$first->name, $second->name]);

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Bantuan Tagihan',
                'description' => 'Pertanyaan seputar tagihan.',
                'sort_order' => 3,
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('categories', [
            'name' => 'Bantuan Tagihan',
            'slug' => 'bantuan-tagihan',
            'description' => 'Pertanyaan seputar tagihan.',
            'sort_order' => 3,
            'is_active' => true,
        ]);
    }

    public function test_category_slug_must_be_unique_and_valid_with_indonesian_errors(): void
    {
        $admin = User::factory()->admin()->create();
        $existing = Category::factory()->create(['name' => 'Laporan Bug', 'slug' => 'laporan-bug']);

        // Auto-generated slug collision
        $this->actingAs($admin)
            ->from(route('admin.categories.index'))
            ->post(route('admin.categories.store'), [
                'name' => 'Laporan Bug',
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasErrors('slug');

        // Explicit duplicate slug on create
        $this->actingAs($admin)
            ->from(route('admin.categories.index'))
            ->post(route('admin.categories.store'), [
                'name' => 'Bug Lain',
                'slug' => 'laporan-bug',
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasErrors(['slug' => 'Slug Category sudah digunakan.']);

        // Invalid slug format
        $this->actingAs($admin)
            ->from(route('admin.categories.index'))
            ->post(route('admin.categories.store'), [
                'name' => 'Valid',
                'slug' => 'Slug Tidak Valid!',
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasErrors('slug');

        // Updating another category to existing slug fails
        $other = Category::factory()->create(['name' => 'Lainnya', 'slug' => 'lainnya']);
        $this->actingAs($admin)
            ->from(route('admin.categories.index'))
            ->patch(route('admin.categories.update', $other), [
                'name' => 'Lainnya',
                'slug' => $existing->slug,
                'sort_order' => 0,
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasErrors(['slug' => 'Slug Category sudah digunakan.']);
    }

    public function test_admin_can_update_category_keeping_its_own_slug(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::factory()->create([
            'name' => 'Pertanyaan',
            'slug' => 'pertanyaan',
            'description' => 'Lama',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.categories.update', $category), [
                'name' => 'Pertanyaan Umum',
                'slug' => 'pertanyaan',
                'description' => 'Deskripsi baru',
                'sort_order' => 5,
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('status');

        $category->refresh();
        $this->assertSame('Pertanyaan Umum', $category->name);
        $this->assertSame('pertanyaan', $category->slug);
        $this->assertSame('Deskripsi baru', $category->description);
        $this->assertSame(5, $category->sort_order);
        $this->assertTrue($category->is_active);
    }

    public function test_deactivating_category_hides_it_from_create_form_while_existing_tickets_keep_it(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $freshCustomer = User::factory()->create();
        $activeCategory = Category::factory()->create(['name' => 'Aktif Selalu']);
        $targetCategory = Category::factory()->create(['name' => 'Segera Nonaktif', 'is_active' => true]);
        $ticket = Ticket::factory()->create([
            'user_id' => $customer->id,
            'category_id' => $targetCategory->id,
            'status' => TicketStatus::Open,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.categories.toggle', $targetCategory))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('status');

        $this->assertFalse($targetCategory->fresh()->is_active);

        // Disappears from Customer new-Ticket form (verified via categories view data & rendered option)
        $this->actingAs($freshCustomer)
            ->get(route('tickets.create'))
            ->assertOk()
            ->assertViewHas('categories', fn ($categories) => $categories->pluck('id')->all() === [$activeCategory->id])
            ->assertSee($activeCategory->name)
            ->assertDontSee('<option value="'.$targetCategory->id.'"', false);

        // Existing ticket still retains and displays its Category
        $this->actingAs($customer)
            ->get(route('tickets.show', $ticket))
            ->assertOk()
            ->assertSee($targetCategory->name);

        $this->actingAs($admin)
            ->get(route('admin.tickets.show', $ticket))
            ->assertOk()
            ->assertSee($targetCategory->name);

        // Can re-activate
        $this->actingAs($admin)
            ->patch(route('admin.categories.toggle', $targetCategory))
            ->assertRedirect(route('admin.categories.index'));

        $this->assertTrue($targetCategory->fresh()->is_active);
    }

    public function test_category_referenced_by_active_or_soft_deleted_ticket_cannot_be_hard_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $activeReferenced = Category::factory()->create(['name' => 'Dipakai Aktif']);
        $trashedReferenced = Category::factory()->create(['name' => 'Dipakai Spam']);

        Ticket::factory()->create(['category_id' => $activeReferenced->id]);
        Ticket::factory()->create([
            'category_id' => $trashedReferenced->id,
            'deleted_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $activeReferenced))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error', fn (string $msg) => str_contains($msg, 'Nonaktifkan'));

        $this->assertDatabaseHas('categories', ['id' => $activeReferenced->id]);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $trashedReferenced))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error', fn (string $msg) => str_contains($msg, 'Nonaktifkan'));

        $this->assertDatabaseHas('categories', ['id' => $trashedReferenced->id]);
    }

    public function test_unreferenced_category_can_be_hard_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $unused = Category::factory()->create(['name' => 'Kategori Kosong']);

        $this->actingAs($admin)
            ->delete(route('admin.categories.destroy', $unused))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('categories', ['id' => $unused->id]);
    }
}
