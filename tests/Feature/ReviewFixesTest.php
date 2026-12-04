<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->category = Category::create(['name' => 'Kopi', 'slug' => 'kopi', 'is_active' => true, 'sort_order' => 1]);
    }

    private function product(string $name, array $extra = []): Product
    {
        return Product::create($extra + ['category_id' => $this->category->id, 'name' => $name, 'slug' => strtolower($name), 'description' => 'x', 'price' => 1000, 'stock' => 5, 'is_active' => true]);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'admin'])->save();

        return $user;
    }

    private function order(User $user, array $products, array $item = []): Order
    {
        $order = Order::create(['order_number' => 'O-' . uniqid(), 'user_id' => $user->id, 'status' => 'pending', 'subtotal' => 1, 'shipping_cost' => 0, 'total' => 1, 'payment_method' => 'transfer', 'payment_status' => 'unpaid', 'shipping_name' => 'a', 'shipping_phone' => '1', 'shipping_address' => 'a', 'shipping_city' => 'a', 'shipping_province' => 'a', 'shipping_postal_code' => '1', 'shipping_type' => 'local']);
        foreach ($products as $p) {
            $order->items()->create($item + ['product_id' => $p->id, 'product_name' => $p->name, 'quantity' => 1, 'price' => 1, 'subtotal' => 1]);
        }

        return $order;
    }

    public function test_unticked_hero_survives_validation_error(): void
    {
        $p = $this->product('Aa', ['is_hero' => true, 'is_featured' => true]);
        $edit = route('admin.products.edit', $p);
        $this->actingAs($this->admin())->get($edit)->assertSee('{ hero: true }', false);
        $this->from($edit)->followingRedirects()->put(route('admin.products.update', $p), ['name' => '', 'is_active' => 1])
            ->assertSee('{ hero: false }', false)
            ->assertDontSee('name="is_featured" value="1" checked', false);
    }

    public function test_hero_order_is_stable_after_delete(): void
    {
        foreach (['A', 'B', 'C', 'D'] as $i => $n) {
            $this->product($n, ['is_hero' => true, 'hero_order' => $i + 1]);
        }
        $this->actingAs($this->admin())->delete(route('admin.products.destroy', Product::where('name', 'A')->first()));
        $this->assertSame(['B' => 1, 'C' => 2, 'D' => 3], Product::inHero()->pluck('hero_order', 'name')->all());

        $b = Product::where('name', 'B')->first();
        $this->put(route('admin.products.update', $b), ['category_id' => $this->category->id, 'name' => 'B', 'description' => 'x', 'price' => 9, 'stock' => 5, 'is_active' => 1, 'is_hero' => 1, 'hero_order' => $b->hero_order])->assertSessionHasNoErrors();
        $this->assertSame(['B', 'C', 'D'], Product::inHero()->pluck('name')->all());
    }

    public function test_home_limits_products_per_tab(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->product("P$i");
        }
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(8, substr_count($html, 'data-card @mouseenter'));
        $this->assertStringContainsString('loading="lazy"', $html);
    }

    public function test_banner_slider_autoplays(): void
    {
        Banner::create(['title' => 'a', 'image' => 'banners/x.png', 'is_active' => true]);
        $this->get('/')->assertOk()->assertSee('}, 6000)', false);
    }

    public function test_order_images_prefer_purchase_snapshot(): void
    {
        $p = $this->product('Kaos', ['thumbnail' => 'products/blue.jpg']);
        $render = fn ($thumb) => Blade::render('<x-product-image :product="$p" :thumbnail="$t" />', ['p' => $p, 't' => $thumb]);
        $this->assertStringContainsString('products/red.jpg', $render('products/red.jpg'));
        $this->assertStringContainsString('products/blue.jpg', $render('products/topeng-panji-1.jpg'));
        $this->assertStringContainsString('products/blue.jpg', $render(null));
    }

    public function test_array_status_does_not_crash(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/pesanan?status[]=pending')->assertOk();
        $this->order($user, [$this->product('Aa')]);
        $this->get('/pesanan?status=pending')->assertOk()->assertSee('Pesan Lagi');
        $this->get('/pesanan?status=shipped')->assertOk()->assertDontSee('Pesan Lagi');
    }

    public function test_deleting_banner_removes_upload_unless_shared(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('banners/u.png', 'x');
        $a = Banner::create(['title' => 'a', 'image' => 'banners/u.png']);
        $b = Banner::create(['title' => 'b', 'image' => 'banners/u.png']);
        $this->actingAs($this->admin())->delete(route('admin.banners.destroy', $a));
        Storage::disk('public')->assertExists('banners/u.png');
        $this->delete(route('admin.banners.destroy', $b));
        Storage::disk('public')->assertMissing('banners/u.png');
    }

    public function test_gallery_hides_sample_photos_and_keeps_uploads(): void
    {
        $p = $this->product('Kaos');
        foreach (['products/keripik-tempe-1.jpg', 'products/asli1.jpg', 'products/asli2.jpg'] as $i => $img) {
            $p->images()->create(['image' => $img, 'sort_order' => $i]);
        }
        $this->get(route('products.show', $p->slug))->assertOk()->assertSee('asli1.jpg')->assertSee('asli2.jpg')->assertDontSee('keripik-tempe-1.jpg');
    }

    public function test_reorder_explains_full_cart(): void
    {
        $user = User::factory()->create();
        $p = $this->product('Aa', ['stock' => 2]);
        $order = $this->order($user, [$p]);
        Cart::create(['user_id' => $user->id])->items()->create(['product_id' => $p->id, 'quantity' => 2, 'price' => 1]);
        $this->actingAs($user)->post(route('orders.reorder', $order->order_number))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'sudah ada di keranjang'));
        $p->update(['is_active' => false]);
        $this->post(route('orders.reorder', $order->order_number))->assertSessionHas('error', fn ($m) => str_contains($m, 'tidak tersedia'));
    }

    public function test_admin_order_queries_do_not_grow_with_items(): void
    {
        $user = User::factory()->create();
        $products = collect(range(1, 10))->map(fn ($i) => $this->product("P$i"));
        $small = $this->order($user, $products->take(1)->all());
        $big = $this->order($user, $products->all());
        $this->actingAs($this->admin());
        $count = function ($o) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('admin.orders.show', $o))->assertOk();

            return count(DB::getQueryLog());
        };
        $count($small);
        $this->assertSame($count($small), $count($big));
    }
}
