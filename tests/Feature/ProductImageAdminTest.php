<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageAdminTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        $category = Category::create(['name' => 'Kopi', 'slug' => 'kopi', 'is_active' => true]);
        $this->product = $this->make($category, 'Kopi');
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
    }

    private function make(Category $category, string $name): Product
    {
        return Product::create(['category_id' => $category->id, 'name' => $name, 'slug' => strtolower($name), 'description' => 'x', 'price' => 1, 'stock' => 1, 'is_active' => true]);
    }

    private function png(string $name = 'a.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function upload(int $count): void
    {
        $this->post(route('admin.products.images.store', $this->product), ['images' => array_map(fn ($i) => $this->png("$i.png"), range(1, $count))])->assertSessionHasNoErrors();
        $this->product->refresh();
    }

    public function test_many_images_upload_and_first_becomes_primary(): void
    {
        $this->upload(6);
        $images = $this->product->images;
        $this->assertCount(6, $images);
        $this->assertSame($images[0]->image, $this->product->thumbnail);
        $this->assertSame([$images[0]->id], $images->where('is_primary', true)->pluck('id')->all());

        $page = $this->get(route('products.show', 'kopi'))->assertOk()->assertSee('1 / 6');
        $images->each(fn ($i) => $page->assertSee(basename($i->image)));
        $this->get(route('admin.products.edit', $this->product))->assertOk()->assertSee('Gambar Produk (6)');
    }

    public function test_sample_thumbnail_is_replaced_but_real_one_is_kept(): void
    {
        $this->product->update(['thumbnail' => 'products/topeng-panji-1.jpg']);
        $this->upload(2);
        $first = $this->product->thumbnail;
        $this->assertTrue($this->product->has_photo);
        $this->upload(1);
        $this->assertSame($first, $this->product->thumbnail);
    }

    public function test_deleting_primary_promotes_next_then_falls_back(): void
    {
        $this->upload(2);
        [$a, $b] = $this->product->images->all();
        $this->delete(route('admin.products.images.destroy', [$this->product, $a]));
        $this->assertSame($b->image, $this->product->refresh()->thumbnail);
        $this->assertTrue($b->refresh()->is_primary);
        Storage::disk('public')->assertMissing($a->image);

        $this->delete(route('admin.products.images.destroy', [$this->product, $b]));
        $this->assertNull($this->product->refresh()->thumbnail);
    }

    public function test_file_used_by_an_order_is_kept(): void
    {
        $this->upload(1);
        $image = $this->product->images[0];
        $order = Order::create(['order_number' => 'O1', 'user_id' => auth()->id(), 'status' => 'pending', 'subtotal' => 1, 'shipping_cost' => 0, 'total' => 1, 'payment_method' => 'transfer', 'payment_status' => 'unpaid', 'shipping_name' => 'a', 'shipping_phone' => '1', 'shipping_address' => 'a', 'shipping_city' => 'a', 'shipping_province' => 'a', 'shipping_postal_code' => '1', 'shipping_type' => 'local']);
        $order->items()->create(['product_id' => $this->product->id, 'product_name' => 'x', 'product_thumbnail' => $image->image, 'quantity' => 1, 'price' => 1, 'subtotal' => 1]);
        $this->delete(route('admin.products.images.destroy', [$this->product, $image]));
        Storage::disk('public')->assertExists($image->image);
    }

    public function test_images_can_be_reordered(): void
    {
        $this->upload(3);
        [$a, $b, $c] = $this->product->images->all();
        $order = fn () => $this->product->images()->pluck('id')->all();
        $move = fn ($i, $d) => $this->patch(route('admin.products.images.move', [$this->product, $i]), ['direction' => $d]);

        $move($c, 'up');
        $this->assertSame([$a->id, $c->id, $b->id], $order());
        $move($a, 'down');
        $this->assertSame([$c->id, $a->id, $b->id], $order());
        $move($c, 'up');
        $move($b, 'down');
        $this->assertSame([$c->id, $a->id, $b->id], $order());
        $move($a, 'x')->assertSessionHasErrors('direction');
    }

    public function test_bad_uploads_and_foreign_images_are_rejected(): void
    {
        $url = route('admin.products.images.store', $this->product);
        $this->post($url)->assertSessionHasErrors('images');
        $this->post($url, ['images' => [UploadedFile::fake()->create('a.txt', 1)]])->assertSessionHasErrors('images.0');

        $this->upload(1);
        $other = $this->make($this->product->category, 'Lain');
        $image = $this->product->images[0];
        $this->delete(route('admin.products.images.destroy', [$other, $image]))->assertNotFound();
        $this->patch(route('admin.products.images.primary', [$other, $image]))->assertNotFound();

        $this->actingAs(User::factory()->create());
        $this->post($url, ['images' => [$this->png()]])->assertForbidden();
    }
}
