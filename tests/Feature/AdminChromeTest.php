<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminChromeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::factory()->create(['name' => 'Bos Toko', 'email' => 'bos@contoh.id']);
        $this->admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($this->admin);
    }

    public function test_topbar_has_store_link_notifications_and_account_menu(): void
    {
        $this->admin->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'x', 'data' => ['message' => 'Pesanan baru #A1', 'order_id' => 7]]);
        $html = $this->get('/admin')->assertOk()->getContent();
        $header = Str::between($html, '<header', '</header>');
        foreach (['Lihat Toko', 'Notifikasi, 1 belum dibaca', 'Pesanan baru #A1', route('admin.orders.show', 7), 'Menu akun Bos Toko', 'bos@contoh.id', 'Keluar', route('profile.edit')] as $text) {
            $this->assertStringContainsString($text, $header, $text);
        }
        $this->assertLessThan(strpos($header, 'aria-label="Notifikasi'), strpos($header, 'Lihat Toko'));
        $this->assertStringNotContainsString('bos@contoh.id', Str::between($html, '<aside', '</aside>'));
    }

    public function test_no_badge_without_unread(): void
    {
        $header = Str::between($this->get('/admin')->getContent(), '<header', '</header>');
        $this->assertStringContainsString('aria-label="Notifikasi"', $header);
        $this->assertStringContainsString('Tidak ada notifikasi baru', $header);
    }

    public function test_icon_actions_with_labels_and_delete_still_works(): void
    {
        $category = Category::create(['name' => 'K', 'slug' => 'k', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Kopi "Enak"', 'slug' => 'kopi', 'description' => 'x', 'price' => 1, 'stock' => 1, 'is_active' => true]);
        Page::create(['title' => 'Tentang', 'slug' => 'tentang', 'content' => 'x', 'is_active' => true]);
        $html = $this->get(route('admin.products.index'))->assertOk()->getContent();
        foreach (['aria-label="Edit"', 'aria-label="Salin"', 'aria-label="Hapus"', 'data-confirm="Produk Kopi &quot;Enak&quot; akan dihapus."', 'data-confirm-title="Hapus produk?"'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->get(route('admin.pages.index'))->assertSee('aria-label="Lihat di toko"', false);
        $this->delete(route('admin.products.destroy', $product))->assertRedirect();
        $this->assertModelMissing($product);
    }

    public function test_checkout_creates_admin_notification_shown_in_topbar(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $category = Category::create(['name' => 'K', 'slug' => 'k', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Kopi', 'slug' => 'kopi', 'description' => 'x', 'price' => 50000, 'stock' => 5, 'is_active' => true]);
        $buyer = User::factory()->create(['name' => 'Budi Pembeli']);
        $this->actingAs($buyer);
        \App\Models\Cart::create(['user_id' => $buyer->id])->items()->create(['product_id' => $product->id, 'quantity' => 1, 'price' => 50000]);
        $this->post(route('checkout.store'), ['shipping_type' => 'pickup', 'shipping_name' => 'Budi', 'shipping_phone' => '0812', 'payment_method' => 'store'])->assertSessionHasNoErrors();
        $order = \App\Models\Order::firstOrFail();

        $this->actingAs($this->admin);
        $header = Str::between($this->get('/admin')->getContent(), '<header', '</header>');
        $this->assertStringContainsString('Notifikasi, 1 belum dibaca', $header);
        $this->assertStringContainsString('Pesanan baru #' . $order->order_number . ' dari Budi Pembeli', $header);
        $this->assertStringContainsString(route('admin.orders.show', $order->id), $header);

        // Membuka halaman notifikasi menandai semuanya sudah dibaca.
        $this->get(route('admin.notifications.index'))->assertOk();
        $this->assertStringContainsString('aria-label="Notifikasi"', Str::between($this->get('/admin')->getContent(), '<header', '</header>'));
    }

    public function test_no_native_browser_dialogs_left(): void
    {
        $views = collect(\Illuminate\Support\Facades\File::allFiles(resource_path('views')))
            ->reject(fn ($f) => in_array($f->getFilename(), ['welcome.blade.php', 'confirm-dialog.blade.php']));
        foreach ($views as $file) {
            $this->assertDoesNotMatchRegularExpression('/\b(confirm|prompt|alert)\(/', $file->getContents(), $file->getRelativePathname());
        }
        $this->get('/admin')->assertSee('x-data="confirmDialog"', false);
        $this->get('/')->assertSee('x-data="confirmDialog"', false);
    }

    public function test_every_admin_page_has_one_title_and_no_duplicate_heading(): void
    {
        $category = Category::create(['name' => 'Kopi', 'slug' => 'kopi', 'is_active' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Kopi Arjuno', 'slug' => 'kopi-arjuno', 'description' => 'x', 'price' => 1, 'stock' => 1, 'is_active' => true]);
        $page = Page::create(['title' => 'Tentang', 'slug' => 'tentang', 'content' => 'x', 'is_active' => true]);
        $banner = \App\Models\Banner::create(['title' => 'Promo', 'image' => 'banners/x.png', 'is_active' => true]);
        $customer = User::factory()->create();
        $order = \App\Models\Order::create(['order_number' => 'MLG-9', 'user_id' => $customer->id, 'status' => 'pending', 'subtotal' => 1, 'shipping_cost' => 0, 'total' => 1, 'payment_method' => 'transfer', 'payment_status' => 'unpaid', 'shipping_name' => 'a', 'shipping_phone' => '1', 'shipping_address' => 'a', 'shipping_city' => 'a', 'shipping_province' => 'a', 'shipping_postal_code' => '1', 'shipping_type' => 'local']);

        $pages = [
            '/admin' => ['Dashboard', false], '/admin/products' => ['Produk', false], '/admin/orders' => ['Pesanan', false],
            '/admin/users' => ['Pengguna', false], '/admin/categories' => ['Kategori', false], '/admin/stok' => ['Stok', false],
            '/admin/banners' => ['Banner', false], '/admin/pages' => ['Halaman', false], '/admin/notifications' => ['Notifikasi', false],
            '/admin/pengaturan' => ['Pengaturan', false], '/admin/beranda' => ['Isi Beranda', false],
            route('admin.products.create', [], false) => ['Tambah Produk', true], route('admin.products.edit', $product, false) => ['Edit Produk', true],
            route('admin.products.copy', $product, false) => ['Salin Produk', true], route('admin.orders.show', $order, false) => ['Detail Pesanan', true],
            route('admin.users.show', $customer, false) => ['Detail Pengguna', true], route('admin.users.edit', $customer, false) => ['Edit Pengguna', true],
            route('admin.categories.edit', $category, false) => ['Edit Kategori', true], route('admin.banners.edit', $banner, false) => ['Edit Banner', true],
            route('admin.pages.create', [], false) => ['Tambah Halaman', true], route('admin.pages.edit', $page, false) => ['Edit Halaman', true],
        ];
        foreach ($pages as $url => [$title, $hasBack]) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match_all('#<h1[^>]*>(.*?)</h1>#s', $html, $h1);
            $this->assertSame([$title], array_map(fn ($t) => trim(strip_tags($t)), $h1[1]), $url);
            $main = Str::between($html, '<main', '</main>');
            preg_match_all('#<h[2-3][^>]*>(.*?)</h[2-3]>#s', $main, $headings);
            $this->assertNotContains($title, array_map(fn ($t) => trim(strip_tags($t)), $headings[1]), "$url: judul diulang di isi");
            $this->assertSame($hasBack, str_contains(Str::between($html, '<header', '</header>'), 'aria-label="Kembali ke'), "$url: tombol kembali");
            $this->assertStringNotContainsString('← Kembali', $main, $url);
        }
    }
}
