<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductCopyTest extends TestCase
{
    use RefreshDatabase;

    private Product $source;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        $category = Category::create(['name' => 'Kopi', 'slug' => 'kopi', 'is_active' => true]);
        foreach (['products/a.jpg', 'products/b.jpg'] as $p) {
            Storage::disk('public')->put($p, 'gambar-' . $p);
        }
        $this->source = Product::create(['category_id' => $category->id, 'name' => 'Kopi Arjuno', 'slug' => 'kopi-arjuno', 'description' => 'Deskripsi panjang', 'short_description' => 'Singkat', 'price' => 65000, 'original_price' => 70000, 'stock' => 40, 'weight' => '250gr', 'origin' => 'Arjuno', 'is_active' => true, 'is_featured' => true, 'thumbnail' => 'products/a.jpg']);
        foreach (['products/a.jpg', 'products/topeng-panji-1.jpg', 'products/b.jpg'] as $i => $p) {
            $this->source->images()->create(['image' => $p, 'sort_order' => $i]);
        }
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
    }

    private function png(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function payload(array $extra = []): array
    {
        return $extra + ['category_id' => $this->source->category_id, 'name' => 'Kopi Arjuno (Salinan)', 'description' => 'Deskripsi panjang', 'price' => 65000, 'stock' => 0];
    }

    public function test_copy_form_is_prefilled(): void
    {
        $this->get(route('admin.products.index'))->assertSee(route('admin.products.copy', $this->source));
        $this->get(route('admin.products.edit', $this->source))->assertSee('Salin Produk');
        $this->get(route('admin.products.copy', $this->source))->assertOk()
            ->assertSee('value="Kopi Arjuno (Salinan)"', false)->assertSee('Deskripsi panjang')->assertSee('value="250gr"', false)
            ->assertSee('Salin 2 foto dari produk asal')->assertSee('name="copy_from" value="' . $this->source->id . '"', false)
            ->assertDontSee('name="is_active" value="1" checked', false)->assertSee('Simpan Salinan');
    }

    public function test_copy_duplicates_image_files(): void
    {
        $this->post(route('admin.products.store'), $this->payload(['copy_from' => $this->source->id, 'copy_images' => 1, 'images' => [$this->png('baru.png')]]))->assertSessionHasNoErrors();
        $copy = Product::latest('id')->first();
        $this->assertNotSame($this->source->slug, $copy->slug);
        $this->assertFalse($copy->is_active);
        $images = $copy->images->pluck('image');
        $this->assertCount(3, $images);
        $this->assertSame($images[0], $copy->thumbnail);
        $this->assertSame('gambar-products/a.jpg', Storage::disk('public')->get($images[0]));
        $this->assertSame('gambar-products/b.jpg', Storage::disk('public')->get($images[1]));
        $this->assertEmpty($images->intersect(['products/a.jpg', 'products/b.jpg']));

        $this->delete(route('admin.products.images.destroy', [$copy, $copy->images[0]]));
        Storage::disk('public')->assertExists('products/a.jpg');
        $this->assertSame('products/a.jpg', $this->source->fresh()->thumbnail);
    }

    public function test_copy_without_images_and_plain_create_with_uploads(): void
    {
        $this->post(route('admin.products.store'), $this->payload(['copy_from' => $this->source->id]))->assertSessionHasNoErrors();
        $this->assertNull(Product::latest('id')->first()->thumbnail);

        $this->post(route('admin.products.store'), $this->payload(['name' => 'Baru', 'is_active' => 1, 'images' => [$this->png('1.png'), $this->png('2.png')]]))
            ->assertRedirect()->assertSessionHasNoErrors();
        $p = Product::latest('id')->first();
        $this->assertCount(2, $p->images);
        $this->assertTrue($p->has_photo);
        $this->post(route('admin.products.store'), $this->payload(['images' => [UploadedFile::fake()->create('x.pdf', 10)]]))->assertSessionHasErrors('images.0');
    }

    public function test_dropzone_rendered_on_forms(): void
    {
        $this->get(route('admin.products.create'))->assertSee('atau seret ke sini')->assertSee('admin\\/uploads\\/images', false)->assertSee('name="uploads[]"', false);
        $this->get(route('admin.products.edit', $this->source))->assertSee('atau seret ke sini');
        $this->get(route('admin.banners.index'))->assertSee('atau seret ke sini');
    }

    public function test_add_and_copy_pages_have_image_column_on_the_right(): void
    {
        foreach ([route('admin.products.create'), route('admin.products.copy', $this->source)] as $url) {
            $dom = new \DOMDocument();
            @$dom->loadHTML($this->get($url)->assertOk()->getContent());
            $form = (new \DOMXPath($dom))->query('//form[contains(@action, "/admin/products") and @method="POST" and contains(@class, "grid")]')->item(0);
            $columns = array_values(array_filter(iterator_to_array($form->childNodes), fn ($n) => $n instanceof \DOMElement && $n->tagName === 'div'));
            $this->assertCount(2, $columns, $url);
            $this->assertStringContainsString('Informasi Produk', $columns[0]->textContent);
            $this->assertStringContainsString('Gambar Produk', $columns[1]->textContent);
            $this->assertStringNotContainsString('Gambar Produk', $columns[0]->textContent);
        }
    }
}
