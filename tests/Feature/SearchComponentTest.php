<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchComponentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_every_search_uses_the_shared_field(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $pages = ['/' => 2, '/produk' => 3];
        foreach ($pages as $url => $count) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame($count, substr_count($html, 'class="search-input'), $url);
        }
        $this->actingAs($admin);
        foreach (['/admin/products', '/admin/stok', '/admin/users', '/admin/orders'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'class="search-input'), $url);
            $this->assertSame(substr_count($html, 'name="search"'), substr_count($html, 'type="search" name="search"'), $url);
        }
    }

    public function test_value_is_kept_escaped_and_clear_link_shown(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
        $this->get('/admin/products?search=' . urlencode('"><b>x'))->assertOk()
            ->assertSee('value="&quot;&gt;&lt;b&gt;x"', false)->assertDontSee('"><b>x', false)
            ->assertSee('aria-label="Hapus pencarian"', false);
        $this->get('/admin/products?search[]=x')->assertOk();
        \App\Models\Category::firstOrCreate(['slug' => 'batik'], ['name' => 'Batik Uji', 'is_active' => true]);
        $this->get('/kategori/batik?search=kain')->assertOk()->assertSee('action="' . route('categories.show', 'batik') . '"', false);
    }

    private function order(User $user, string $number, string $name, string $product, string $status = 'pending'): \App\Models\Order
    {
        $order = \App\Models\Order::create(['order_number' => $number, 'user_id' => $user->id, 'status' => $status, 'subtotal' => 1, 'shipping_cost' => 0, 'total' => 1, 'payment_method' => 'transfer', 'payment_status' => 'unpaid', 'shipping_name' => $name, 'shipping_phone' => '0812' . substr($number, -3), 'shipping_address' => 'a', 'shipping_city' => 'a', 'shipping_province' => 'a', 'shipping_postal_code' => '1', 'shipping_type' => 'local']);
        $order->items()->create(['product_name' => $product, 'quantity' => 1, 'price' => 1, 'subtotal' => 1]);

        return $order;
    }

    public function test_order_search_for_admin_and_customer(): void
    {
        $budi = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@contoh.id']);
        $sari = User::factory()->create(['name' => 'Sari', 'email' => 'sari@contoh.id']);
        $this->order($budi, 'MLG-100', 'Budi S', 'Keripik Tempe', 'shipped');
        $this->order($budi, 'MLG-200', 'Budi S', 'Kopi Arjuno');
        $this->order($sari, 'MLG-300', 'Penerima Sari', 'Topeng 100%');

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
        $count = fn ($q) => substr_count($this->get('/admin/orders?' . $q)->assertOk()->getContent(), '>MLG-');
        $this->assertSame(1, $count('search=MLG-300'));
        $this->assertSame(2, $count('search=budi%40contoh'));
        $this->assertSame(1, $count('search=Penerima'));
        $this->assertSame(1, $count('search=0812200'));
        $this->assertSame(1, $count('search=Budi&status=shipped'));
        $this->assertSame(0, $count('search=%25'));
        $this->assertSame(3, $count('status[]=x&search[]=y'));
        $this->get('/admin/orders?search=Budi')->assertSee('search=Budi', false);

        $this->actingAs($budi);
        $mine = fn ($q) => substr_count($this->get('/pesanan?' . $q)->assertOk()->getContent(), '<article');
        $this->assertSame(1, $mine('search=kopi'));
        $this->assertSame(1, $mine('search=MLG-100'));
        $this->assertSame(0, $mine('search=MLG-300'));
        $this->get('/pesanan?search=zzz')->assertSee('Tidak ada pesanan yang cocok');
    }

    public function test_admin_list_search_lives_in_the_table_card(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
        foreach (['/admin/products', '/admin/stok', '/admin/orders', '/admin/users'] as $url) {
            $dom = new \DOMDocument();
            @$dom->loadHTML($this->get($url)->assertOk()->getContent());
            $input = (new \DOMXPath($dom))->query('//input[@type="search"]')->item(0);
            $card = $input;
            while ($card && $card->nodeName !== 'section') {
                $card = $card->parentNode;
            }
            $this->assertNotNull($card, "$url: pencarian tidak di dalam kartu daftar");
            $this->assertSame(1, (new \DOMXPath($dom))->query('.//table', $card)->length, "$url: tabel tidak di kartu yang sama");
        }
    }
}
