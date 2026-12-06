<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->category = Category::create(['name' => 'Batik & Kain', 'slug' => 'batik', 'description' => 'Batik asli.', 'is_active' => true]);
    }

    private function product(array $extra = []): Product
    {
        static $n = 0;

        return Product::create($extra + ['category_id' => $this->category->id, 'name' => 'Kain ' . ++$n, 'slug' => "kain-$n", 'description' => 'Isi', 'price' => 1000, 'stock' => 5, 'is_active' => true]);
    }

    private function schemas(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(fn ($j) => json_decode($j, true, 512, JSON_THROW_ON_ERROR), $m[1]);
    }

    private function canonical(string $url): string
    {
        preg_match('/rel="canonical" href="([^"]+)/', $this->get($url)->assertOk()->getContent(), $m);

        return html_entity_decode($m[1]);
    }

    public function test_home_meta(): void
    {
        $this->product(['is_featured' => true]);
        $html = $this->get('/')->assertOk()->assertSee('<title>Oleh-oleh Khas Malang', false)->assertSee('og:image', false)->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $store = $this->schemas($html)[0]['@graph'][0];
        $this->assertSame('Store', $store['@type']);
        $this->assertSame('65142', $store['address']['postalCode']);
        $this->assertSame('09:00', $store['openingHoursSpecification'][0]['opens']);
    }

    public function test_product_schema_and_escaping(): void
    {
        $p = $this->product(['name' => 'A "x" </script><b>', 'stock' => 0, 'price' => 25000, 'thumbnail' => 'products/asli.jpg']);
        $html = $this->get(route('products.show', $p->slug))->assertOk()->getContent();
        $this->assertStringNotContainsString('</script><b>', $html);
        $this->assertStringNotContainsString('&amp;quot;', $html);
        $schema = collect($this->schemas($html))->firstWhere('@type', 'Product');
        $this->assertSame($p->name, $schema['name']);
        $this->assertSame([25000, 'https://schema.org/OutOfStock'], [$schema['offers']['price'], $schema['offers']['availability']]);
        $this->assertStringContainsString('products/asli.jpg', $schema['image'][0]);
        $this->assertArrayNotHasKey('aggregateRating', $schema);
        $this->assertNotNull(collect($this->schemas($html))->firstWhere('@type', 'BreadcrumbList'));
    }

    public function test_catalog_canonical_and_robots(): void
    {
        for ($i = 0; $i < 13; $i++) {
            $this->product();
        }
        $base = route('products.index');
        $this->assertSame($base, $this->canonical('/produk?sort=price_asc&utm_source=x'));
        $cat = route('categories.show', 'batik');
        $this->assertSame($cat, $this->canonical('/kategori/batik?search=a'));
        $this->assertSame("$cat?page=2", $this->canonical('/kategori/batik?page=2'));
        foreach (['/produk?sort=price_asc', '/produk?search=kain', '/kategori/batik?min_price=1'] as $url) {
            $this->get($url)->assertSee('content="noindex,follow"', false);
        }
        foreach (['/produk', '/kategori/batik', '/produk?page=2'] as $url) {
            $this->get($url)->assertSee('content="index,follow', false);
        }
        $this->get('/kategori/batik')->assertSee('<title>Batik &amp; Kain | malangan.com</title>', false)->assertSee('content="Batik asli."', false);
        $this->get('/kategori/tidak-ada')->assertNotFound();
        $this->get('/produk?category=batik&sort=price_asc')->assertStatus(301)->assertRedirect(route('categories.show', ['slug' => 'batik', 'sort' => 'price_asc']));
        $this->get('/produk?search[]=x&category[]=y&sort[]=z&page[]=1&min_price=abc')->assertOk();
        $this->get('/kategori/batik?search[]=x&sort[]=z&page[]=1')->assertOk();
    }

    public function test_sitemap_lists_only_public_urls(): void
    {
        $on = $this->product();
        $off = $this->product(['is_active' => false]);
        Category::create(['name' => 'Kosong', 'slug' => 'kosong', 'is_active' => true]);
        Page::create(['title' => 'T', 'slug' => 'tentang', 'content' => 'x', 'is_active' => true]);
        $res = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $urls = array_map('strval', simplexml_load_string($res->getContent())->xpath('//*[local-name()="loc"]'));
        $this->assertContains(route('products.show', $on->slug), $urls);
        $this->assertContains(route('categories.show', 'batik'), $urls);
        $this->assertContains(route('pages.show', 'tentang'), $urls);
        $this->assertNotContains(route('products.show', $off->slug), $urls);
        $this->assertNotContains(route('categories.show', 'kosong'), $urls);
    }

    public function test_private_pages_are_noindex_and_404_is_themed(): void
    {
        foreach (['/login', '/register', '/keranjang'] as $url) {
            $this->get($url)->assertOk()->assertSee('content="noindex,nofollow"', false);
        }
        $this->get('/tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
        $this->get('/produk/tidak-ada')->assertNotFound()->assertSee('noindex', false);
    }

    public function test_views_do_not_change_lastmod(): void
    {
        $p = $this->product();
        $before = $p->fresh()->updated_at;
        $this->travel(1)->days();
        $this->get(route('products.show', $p->slug));
        $this->assertEquals($before, $p->fresh()->updated_at);
        $this->assertSame(1, (int) $p->fresh()->views);
    }

    public function test_google_verification_setting(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
        $this->put(route('admin.settings.update'), ['google_verification' => '<meta>'])->assertSessionHasErrors('google_verification');
        $this->put(route('admin.settings.update'), ['google_verification' => 'abc_123-X'])->assertSessionHasNoErrors();
        $this->assertSame('abc_123-X', Setting::get('google_verification'));
        $this->get('/')->assertSee('<meta name="google-site-verification" content="abc_123-X">', false);
    }
}
