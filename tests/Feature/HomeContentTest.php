<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\HomeContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeContentTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $category = Category::create(['name' => 'Topeng', 'slug' => 'topeng', 'is_active' => true]);
        $this->product = Product::create(['category_id' => $category->id, 'name' => 'Topeng Panji', 'slug' => 'topeng-panji', 'description' => 'x', 'price' => 1, 'stock' => 1, 'is_active' => true]);
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
    }

    private function payload(array $override = []): array
    {
        return array_replace_recursive([
            'quality' => ['title' => "Asli\r\nMalang <b>", 'text_left' => 'Kiri baru', 'text_right' => '', 'product_id' => $this->product->id, 'marquee' => 'Arek Malang'],
            'sentra' => ['title' => 'Sentra Pilihan', 'items' => [
                ['place' => 'Tumpang', 'info' => 'Kopi', 'link' => '/produk?search=kopi'],
                ['place' => 'Singosari', 'info' => '', 'link' => 'https://malangan.com/produk'],
            ]],
        ], $override);
    }

    public function test_defaults_match_previous_homepage(): void
    {
        $this->get('/')->assertOk()->assertSee('Kualitas<br />', false)->assertSee('Sentra kami')->assertSee('Sanan')->assertSee('/produk?category=topeng-kesenian', false)
            ->assertSee('Setiap produk dipilih langsung');
        $this->get(route('admin.home-content.edit'))->assertOk()->assertSee('Kualitas Tanpa Tanding')->assertSee('Isi Beranda');
    }

    public function test_admin_edits_are_shown_safely(): void
    {
        $this->put(route('admin.home-content.update'), $this->payload())->assertSessionHasNoErrors();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('Asli<br />' . "\n" . 'Malang &lt;b&gt;', $html);
        $this->assertStringNotContainsString('Malang <b>', $html);
        foreach (['Kiri baru', 'Arek Malang', 'Sentra Pilihan', 'Tumpang', 'Singosari', 'href="/produk?search=kopi"', 'id="kualitas"'] as $text) {
            $this->assertStringContainsString($text, $html, $text);
        }
        $this->assertStringNotContainsString('Dari topeng kayu', $html);
        $this->assertStringNotContainsString('Sanan', $html);
        $this->assertSame(2, substr_count($html, '<span>Arek Malang</span>') ? 2 : 0);
        $this->assertSame($this->product->id, HomeContent::quality()['product_id']);
    }

    public function test_validation_and_empty_sentra_hides_section(): void
    {
        $bad = $this->payload(['quality' => ['title' => '', 'product_id' => 999], 'sentra' => ['items' => [['place' => '', 'info' => '', 'link' => 'javascript:alert(1)']]]]);
        $this->put(route('admin.home-content.update'), $bad)->assertSessionHasErrors(['quality.title', 'quality.product_id', 'sentra.items.0.place', 'sentra.items.0.link']);
        $this->put(route('admin.home-content.update'), $this->payload(['sentra' => ['items' => array_fill(0, 9, ['place' => 'A', 'info' => '', 'link' => '/'])]]))->assertSessionHasErrors('sentra.items');

        $data = $this->payload();
        unset($data['sentra']['items']);
        $this->put(route('admin.home-content.update'), $data)->assertSessionHasNoErrors();
        $this->get('/')->assertOk()->assertDontSee('id="sentra"', false);
    }

    public function test_customer_cannot_edit(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.home-content.edit'))->assertForbidden();
        $this->put(route('admin.home-content.update'), $this->payload())->assertForbidden();
    }
}
