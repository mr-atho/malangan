<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductBulkSortTest extends TestCase
{
    use RefreshDatabase;

    private Category $kopi;

    private Category $batik;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->kopi = Category::create(['name' => 'Kopi', 'slug' => 'kopi', 'is_active' => true]);
        $this->batik = Category::create(['name' => 'Batik', 'slug' => 'batik', 'is_active' => true]);
        $admin = User::factory()->create(['name' => 'Bos']);
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
    }

    private function product(string $name, array $extra = []): Product
    {
        return Product::create($extra + ['category_id' => $this->kopi->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name), 'description' => 'x', 'price' => 1000, 'stock' => 5, 'is_active' => true]);
    }

    private function names(string $query): array
    {
        preg_match_all('#<p class="font-medium text-gray-800">([^<]+)</p>#', $this->get('/admin/products?' . $query)->assertOk()->getContent(), $m);

        return $m[1];
    }

    public function test_product_list_has_selection_filters_and_bulk_actions(): void
    {
        $this->product('A');
        $html = $this->get('/admin/products')->assertOk()->getContent();
        foreach (['x-data="bulkPicker"', 'aria-label="Pilih semua di halaman ini"', 'aria-label="Pilih A"', 'Kategori: Semua', 'Status: Semua', 'Baris per halaman', 'products-select:'] as $needle) {
            $this->assertStringContainsString($needle, $html, $needle);
        }
    }

    public function test_bulk_activate_deactivate_delete(): void
    {
        $a = $this->product('A', ['is_hero' => true, 'hero_order' => 1]);
        $b = $this->product('B', ['is_active' => false]);
        $c = $this->product('C', ['is_hero' => true, 'hero_order' => 2]);
        $buyer = User::factory()->create();
        $order = Order::create(['order_number' => 'O1', 'user_id' => $buyer->id, 'status' => 'pending', 'subtotal' => 1, 'shipping_cost' => 0, 'total' => 1, 'payment_method' => 'transfer', 'payment_status' => 'unpaid', 'shipping_name' => 'a', 'shipping_phone' => '1', 'shipping_address' => 'a', 'shipping_city' => 'a', 'shipping_province' => 'a', 'shipping_postal_code' => '1', 'shipping_type' => 'local']);
        $item = $order->items()->create(['product_id' => $a->id, 'product_name' => 'A', 'quantity' => 1, 'price' => 1, 'subtotal' => 1]);

        $this->post(route('admin.products.bulk'), ['action' => 'activate', 'ids' => "{$a->id},{$b->id}"])->assertSessionHas('success', '1 produk diperbarui. 1 dilewati.');
        $this->assertTrue($b->fresh()->is_active);
        $this->post(route('admin.products.bulk'), ['action' => 'deactivate', 'ids' => (string) $a->id]);
        $this->assertFalse($a->fresh()->is_active);
        $this->assertSame([$c->id => 1], Product::inHero()->pluck('hero_order', 'id')->all());

        $this->post(route('admin.products.bulk'), ['action' => 'delete', 'ids' => "{$a->id},{$b->id}"])->assertSessionHas('success', '2 produk dihapus.')->assertSessionHas('bulk_done', true);
        $this->assertModelMissing($a);
        $this->assertNull($item->fresh()->product_id);
        $this->assertSame('A', $item->fresh()->product_name);
    }

    public function test_delete_all_matching_requires_filter_and_count(): void
    {
        foreach (['Kopi 1', 'Kopi 2', 'Kopi 3'] as $n) {
            $this->product($n);
        }
        $keep = $this->product('Batik Tulis', ['category_id' => $this->batik->id]);
        $this->post(route('admin.products.bulk'), ['action' => 'delete_matching', 'confirm_count' => 4])->assertSessionHas('error');
        $this->post(route('admin.products.bulk'), ['action' => 'delete_matching', 'category' => (string) $this->kopi->id, 'confirm_count' => 2])->assertSessionHas('error');
        $this->post(route('admin.products.bulk'), ['action' => 'delete_matching', 'category' => (string) $this->kopi->id, 'confirm_count' => 3])->assertSessionHas('success', '3 produk dihapus.');
        $this->assertSame([$keep->id], Product::pluck('id')->all());
    }

    public function test_filters_and_sorting(): void
    {
        $this->product('Beta', ['price' => 300, 'stock' => 1]);
        $this->product('Alfa', ['price' => 100, 'stock' => 9, 'is_active' => false]);
        $this->product('Gamma', ['price' => 200, 'stock' => 5, 'category_id' => $this->batik->id]);

        $this->assertSame(['Alfa', 'Beta', 'Gamma'], $this->names('sort=name&dir=asc'));
        $this->assertSame(['Beta', 'Gamma', 'Alfa'], $this->names('sort=price&dir=desc'));
        $this->assertSame(['Beta', 'Gamma', 'Alfa'], $this->names('sort=stock&dir=asc'));
        $this->assertSame(['Gamma', 'Beta', 'Alfa'], array_slice($this->names('sort=category&dir=asc'), 0, 1) + $this->names('sort=category&dir=asc'));
        $this->assertSame(['Alfa'], $this->names('status=inactive'));
        $this->assertSame(['Gamma'], $this->names('category=' . $this->batik->id));
        $this->assertSame(3, count($this->names('sort=hacker&dir=sideways')));
        $this->get('/admin/products?sort=price&dir=asc&status=active')->assertSee('aria-sort="ascending"', false)
            ->assertSee('status=active', false);
    }

    public function test_user_and_order_sorting(): void
    {
        User::factory()->create(['name' => 'Zaki']);
        User::factory()->create(['name' => 'Anton']);
        preg_match_all('#title="([^"]+)">\1#', $this->get('/admin/users?sort=name&dir=asc')->assertOk()->getContent(), $m);
        $this->assertSame(['Anton', 'Bos', 'Zaki'], array_values(array_filter($m[1], fn ($t) => ! str_contains($t, '@'))));
        $this->get('/admin/orders?sort=total&dir=asc')->assertOk()->assertSee('aria-sort="ascending"', false);
    }

    public function test_order_bulk_status_change(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $buyer = User::factory()->create();
        $make = fn ($n, $status) => Order::create(['order_number' => $n, 'user_id' => $buyer->id, 'status' => $status, 'subtotal' => 1, 'shipping_cost' => 0, 'total' => 1, 'payment_method' => 'transfer', 'payment_status' => 'unpaid', 'shipping_name' => 'Budi', 'shipping_phone' => '1', 'shipping_address' => 'a', 'shipping_city' => 'a', 'shipping_province' => 'a', 'shipping_postal_code' => '1', 'shipping_type' => 'local']);
        [$a, $b, $c] = [$make('O1', 'pending'), $make('O2', 'processing'), $make('O3', 'shipped')];

        $html = $this->get('/admin/orders')->assertOk()->getContent();
        $this->assertStringContainsString('aria-label="Pilih O1"', $html);
        $this->assertStringContainsString('Jadikan Dikirim', $html);
        $this->assertStringNotContainsString(">Hapus</button>", \Illuminate\Support\Str::between($html, 'role="region"', '</div>'));

        $this->post(route('admin.orders.bulk'), ['action' => 'shipped', 'ids' => "{$a->id},{$b->id},{$c->id}"])
            ->assertSessionHas('success', '2 pesanan diubah ke Dikirim. 1 dilewati karena statusnya sudah sama.');
        $this->assertSame(['shipped', 'shipped', 'shipped'], Order::orderBy('id')->pluck('status')->all());
        $this->assertNotNull($a->fresh()->shipped_at);
        \Illuminate\Support\Facades\Notification::assertSentToTimes($buyer, \App\Notifications\OrderStatusUpdatedNotification::class, 2);

        $this->post(route('admin.orders.bulk'), ['action' => 'delivered', 'ids' => (string) $a->id]);
        $this->assertSame('paid', $a->fresh()->payment_status);
        $this->post(route('admin.orders.bulk'), ['action' => 'hapus', 'ids' => (string) $a->id])->assertSessionHasErrors('action');
        $this->patch(route('admin.orders.status', $b), ['status' => 'cancelled']);
        $this->assertSame('cancelled', $b->fresh()->status);
    }
}
