<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryAdminTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->category = Category::create(['name' => 'Batik Malang', 'slug' => 'batik-malang', 'icon' => '👘', 'description' => 'Lama', 'is_active' => true, 'sort_order' => 4]);
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
    }

    public function test_edit_keeps_slug_and_updates_fields(): void
    {
        $this->get(route('admin.categories.index'))->assertSee(route('admin.categories.edit', $this->category));
        $this->get(route('admin.categories.edit', $this->category))->assertOk()->assertSee('value="Batik Malang"', false)->assertSee('Lama');
        $this->put(route('admin.categories.update', $this->category), ['name' => 'Batik & Kain Malang', 'icon' => '🧵', 'description' => 'Baru', 'sort_order' => 2])
            ->assertRedirect(route('admin.categories.index'));
        $c = $this->category->fresh();
        $this->assertSame(['Batik & Kain Malang', 'batik-malang', '🧵', 'Baru', 2, false], [$c->name, $c->slug, $c->icon, $c->description, (int) $c->sort_order, $c->is_active]);
    }

    public function test_slug_can_change_and_old_address_redirects(): void
    {
        Product::create(['category_id' => $this->category->id, 'name' => 'Kain Tulis', 'slug' => 'kain', 'description' => 'x', 'price' => 1, 'stock' => 1, 'is_active' => true]);
        $this->put(route('admin.categories.update', $this->category), ['name' => 'Batik & Kain', 'slug' => 'batik-kain', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame('batik-kain', $this->category->fresh()->slug);

        $this->get('/kategori/batik-malang?sort=termurah')->assertStatus(301)
            ->assertRedirect(route('categories.show', ['slug' => 'batik-kain', 'sort' => 'termurah']));
        // Alamat lama gaya /produk?category= langsung ke alamat terbaru, tanpa lompatan ganda.
        $this->get('/produk?category=batik-malang')->assertStatus(301)->assertRedirect(route('categories.show', 'batik-kain'));
        $this->get('/kategori/batik-kain')->assertOk()->assertSee('Kain Tulis');

        // Ganti lagi: alamat paling awal tetap dialihkan ke alamat terbaru.
        $this->put(route('admin.categories.update', $this->category), ['name' => 'Batik & Kain', 'slug' => 'kain-malang', 'is_active' => 1]);
        $this->get('/kategori/batik-malang')->assertRedirect(route('categories.show', 'kain-malang'));
        $this->get('/kategori/batik-kain')->assertRedirect(route('categories.show', 'kain-malang'));
        $this->get(route('admin.categories.edit', $this->category))->assertSee('batik-malang')->assertSee('/kategori/');

        // Kembali ke alamat lama: tidak ada pengalihan berputar.
        $this->put(route('admin.categories.update', $this->category), ['name' => 'Batik & Kain', 'slug' => 'batik-malang', 'is_active' => 1]);
        $this->get('/kategori/batik-malang')->assertOk();
        $this->assertFalse(\App\Models\CategoryRedirect::where('old_slug', 'batik-malang')->exists());
    }

    public function test_slug_validation(): void
    {
        Category::create(['name' => 'Kopi', 'slug' => 'kopi', 'is_active' => true]);
        foreach (['Ada Spasi', 'huruf-BESAR', '-awal', 'kopi', ''] as $bad) {
            $this->put(route('admin.categories.update', $this->category), ['name' => 'Batik Malang', 'slug' => $bad])->assertSessionHasErrors('slug');
        }
        $this->assertSame('batik-malang', $this->category->fresh()->slug);
    }

    public function test_icon_picker_and_footer_follow_category_data(): void
    {
        $this->get(route('admin.categories.edit', $this->category))->assertSee('Pilih ikon')->assertSee('Ikon 🍜');
        $this->put(route('admin.categories.update', $this->category), ['name' => 'Batik Tulis', 'slug' => 'batik-tulis', 'icon' => '🎨', 'is_active' => 1]);
        $this->assertSame('🎨', $this->category->fresh()->icon);
        $this->get('/')->assertSee('Batik Tulis')->assertSee(route('categories.show', 'batik-tulis'), false);
    }

    public function test_duplicate_names_and_slugs(): void
    {
        $other = Category::create(['name' => 'Kopi', 'slug' => 'kopi', 'is_active' => true]);
        $this->put(route('admin.categories.update', $other), ['name' => 'Batik Malang'])->assertSessionHasErrors('name');
        $this->post(route('admin.categories.store'), ['name' => 'Batik Malang'])->assertSessionHasErrors('name');
        Category::create(['name' => 'Lain', 'slug' => 'batik-malang-baru', 'is_active' => true]);
        $this->post(route('admin.categories.store'), ['name' => 'Batik Malang Baru', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame('batik-malang-baru-2', Category::where('name', 'Batik Malang Baru')->value('slug'));
        $this->get(route('admin.categories.create'))->assertRedirect(route('admin.categories.index'));
    }

    public function test_category_with_products_is_not_deleted(): void
    {
        $product = Product::create(['category_id' => $this->category->id, 'name' => 'Kain', 'slug' => 'kain', 'description' => 'x', 'price' => 1, 'stock' => 1, 'is_active' => true]);
        $this->delete(route('admin.categories.destroy', $this->category))->assertSessionHas('error');
        $this->assertModelExists($this->category);
        $this->assertModelExists($product);
        $product->delete();
        $this->delete(route('admin.categories.destroy', $this->category))->assertSessionHas('success');
        $this->assertModelMissing($this->category);
    }
}
