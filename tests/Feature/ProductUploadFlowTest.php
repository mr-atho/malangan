<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\StagedUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Foto terunggah lebih dulu, lalu ikut tersimpan bersama produk; aksi galeri tanpa muat ulang. */
class ProductUploadFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        $this->category = Category::create(['name' => 'Kopi', 'slug' => 'kopi', 'is_active' => true]);
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($this->admin);
    }

    private function png(string $name = 'a.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function stage(): string
    {
        return $this->postJson(route('admin.uploads.images'), ['image' => $this->png()])->assertCreated()->json('path');
    }

    private function product(array $extra = []): array
    {
        return array_merge(['category_id' => $this->category->id, 'name' => 'Kopi Arjuno', 'description' => 'x', 'price' => 1000, 'stock' => 3, 'is_active' => 1], $extra);
    }

    public function test_staged_photos_are_saved_with_new_product_in_order(): void
    {
        [$a, $b] = [$this->stage(), $this->stage()];
        $this->assertStringStartsWith('tmp-uploads/' . $this->admin->id . '/', $a);

        $this->post(route('admin.products.store'), $this->product(['uploads' => [$a, $b]]))->assertSessionHasNoErrors();

        $product = Product::with('images')->sole();
        $this->assertCount(2, $product->images);
        $this->assertSame('products/' . basename($a), $product->thumbnail);
        $this->assertSame(['products/' . basename($a), 'products/' . basename($b)], $product->images->pluck('image')->all());
        Storage::disk('public')->assertMissing($a);
        Storage::disk('public')->assertExists('products/' . basename($b));
    }

    public function test_validation_error_keeps_staged_photos_on_the_form(): void
    {
        $a = $this->stage();
        $this->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->product(['name' => '', 'uploads' => [$a]]))
            ->assertSessionHasErrors('name');
        $this->assertSame(0, Product::count());
        Storage::disk('public')->assertExists($a);

        $this->get(route('admin.products.create'))->assertSee(basename($a), false);
    }

    public function test_foreign_or_missing_staged_paths_are_rejected(): void
    {
        $other = User::factory()->create();
        $other->forceFill(['role' => 'admin'])->save();
        $theirs = $this->actingAs($other)->postJson(route('admin.uploads.images'), ['image' => $this->png()])->json('path');

        $this->actingAs($this->admin);
        foreach ([$theirs, 'tmp-uploads/' . $this->admin->id . '/' . str_repeat('a', 40) . '.png', 'products/x.png', '../.env'] as $bad) {
            $this->post(route('admin.products.store'), $this->product(['uploads' => [$bad]]))->assertSessionHasErrors('uploads');
        }
        $this->assertSame(0, Product::count());
        Storage::disk('public')->assertExists($theirs);
    }

    public function test_upload_endpoint_rejects_non_images_and_non_admins(): void
    {
        $this->postJson(route('admin.uploads.images'), ['image' => UploadedFile::fake()->create('a.txt', 1)])->assertStatus(422)->assertJsonValidationErrors('image');
        $this->actingAs(User::factory()->create())->postJson(route('admin.uploads.images'), ['image' => $this->png()])->assertForbidden();
    }

    public function test_update_stays_on_edit_page_and_gallery_actions_return_json(): void
    {
        $this->post(route('admin.products.store'), $this->product());
        $product = Product::sole();

        $this->put(route('admin.products.update', $product), $this->product(['name' => 'Kopi Baru']))
            ->assertRedirect(route('admin.products.edit', $product));

        $json = $this->postJson(route('admin.products.images.store', $product), ['images' => [$this->png('1.png')]])->assertOk()->json();
        $this->postJson(route('admin.products.images.store', $product), ['images' => [$this->png('2.png')]])->assertOk();
        $this->assertCount(1, $json['images']);
        $this->assertTrue($json['images'][0]['primary']);

        $images = $product->images()->get();
        $res = $this->patchJson(route('admin.products.images.primary', [$product, $images[1]]))->assertOk()->json('images');
        $this->assertSame([false, true], array_column($res, 'primary'));
        $res = $this->patchJson(route('admin.products.images.move', [$product, $images[1]]), ['direction' => 'up'])->assertOk()->json('images');
        $this->assertSame($images[1]->id, $res[0]['id']);
        $res = $this->deleteJson(route('admin.products.images.destroy', [$product, $images[1]]))->assertOk()->json('images');
        $this->assertCount(1, $res);
        $this->assertTrue($res[0]['primary']);
    }

    public function test_prune_removes_only_old_staged_files(): void
    {
        $old = $this->stage();
        $new = $this->stage();
        touch(Storage::disk('public')->path($old), now()->subDays(2)->getTimestamp());
        $this->assertSame(1, StagedUpload::prune(24));
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($new);
    }
}
