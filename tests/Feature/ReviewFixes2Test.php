<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\HomeContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewFixes2Test extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->category = Category::create(['name' => 'Kopi', 'slug' => 'kopi', 'is_active' => true]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    private function product(string $name, array $extra = []): Product
    {
        return Product::create($extra + ['category_id' => $this->category->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name) . rand(1, 99999), 'description' => 'x', 'price' => 1, 'stock' => 1, 'is_active' => true]);
    }

    private function homePayload(array $override = []): array
    {
        return array_replace_recursive([
            'quality' => ['title' => 'Judul', 'text_left' => '', 'text_right' => '', 'product_id' => '', 'marquee' => 'Malangan'],
            'sentra' => ['title' => 'Sentra', 'items' => [['place' => 'A', 'info' => '', 'link' => '/produk']]],
        ], $override);
    }

    public function test_search_with_percent_and_underscore_on_sqlite(): void
    {
        $this->assertSame('sqlite', \DB::getDriverName());
        $this->product('Kopi_Arjuno');
        $this->product('Kopi Arjuno');
        $this->product('Diskon 50% Batik');
        $this->product('Diskon 500 Batik');
        $this->actingAs($this->admin());
        $count = fn ($q) => substr_count($this->get('/admin/products?search=' . urlencode($q))->assertOk()->getContent(), 'aria-label="Salin"');
        $this->assertSame(1, $count('Kopi_Arjuno'));
        $this->assertSame(1, $count('50%'));
        $this->assertSame(2, $count('Kopi'));
        $this->assertSame(0, $count('!'));
        $this->assertSame(1, substr_count($this->get('/produk?search=' . urlencode('Kopi_Arjuno'))->getContent(), 'card-product group'));
        $this->assertSame(1, substr_count($this->get('/admin/users?search=' . urlencode(auth()->user()->email))->getContent(), 'aria-label="Detail"'));
    }

    public function test_local_links_cannot_escape_to_other_sites(): void
    {
        $this->actingAs($this->admin());
        foreach (['/\\evil.example', '//evil.example', 'javascript:alert(1)'] as $bad) {
            $this->put(route('admin.home-content.update'), $this->homePayload(['sentra' => ['items' => [['place' => 'A', 'info' => '', 'link' => $bad]]]]))->assertSessionHasErrors('sentra.items.0.link');
        }
        $this->put(route('admin.home-content.update'), $this->homePayload())->assertSessionHasNoErrors();
    }

    public function test_crlf_title_within_limit_and_cleared_sentra_stays_cleared(): void
    {
        $this->actingAs($this->admin());
        $title = str_repeat('a', 29) . "\r\n" . str_repeat('b', 30);
        $this->put(route('admin.home-content.update'), $this->homePayload(['quality' => ['title' => $title]]))->assertSessionHasNoErrors();
        $this->assertSame(str_repeat('a', 29) . "\n" . str_repeat('b', 30), HomeContent::quality()['title']);

        $payload = $this->homePayload(['sentra' => ['title' => '']]);
        unset($payload['sentra']['items']);
        $this->from(route('admin.home-content.edit'))->followingRedirects()->put(route('admin.home-content.update'), $payload)
            ->assertSee('Periksa kembali')->assertSee('x-data="{ items: [],', false);
    }

    public function test_inactive_chosen_product_is_kept_and_labelled(): void
    {
        $this->actingAs($this->admin());
        $p = $this->product('Topeng Lama');
        $this->put(route('admin.home-content.update'), $this->homePayload(['quality' => ['product_id' => $p->id]]));
        $p->update(['is_active' => false]);
        $this->get(route('admin.home-content.edit'))->assertSee('Topeng Lama (nonaktif', false)->assertSee('value="' . $p->id . '" selected', false);
    }

    public function test_header_search_only_prefilled_on_product_list(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $nav = fn ($url) => \Illuminate\Support\Str::between($this->get($url)->assertOk()->getContent(), '<nav', '</nav>');
        $this->assertStringNotContainsString('INV-001', $nav('/pesanan?search=INV-001'));
        $this->assertStringContainsString('value="kopi"', $nav('/produk?search=kopi'));
    }

    public function test_existing_long_category_data_still_saves(): void
    {
        $this->actingAs($this->admin());
        $this->category->update(['description' => str_repeat('d', 700), 'icon' => str_repeat('🍜', 10), 'sort_order' => 1500]);
        $this->put(route('admin.categories.update', $this->category), ['name' => 'Kopi Baru', 'description' => str_repeat('d', 700), 'icon' => str_repeat('🍜', 10), 'sort_order' => 1500, 'is_active' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame('Kopi Baru', $this->category->fresh()->name);
    }

    public function test_confirm_dialog_resets_after_back_navigation(): void
    {
        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('@confirm-reset.window="open = false; busy = false"', $html);
        $this->assertStringContainsString("new CustomEvent('confirm-reset')", $html);
    }
}
