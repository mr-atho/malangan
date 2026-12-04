<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockBulkTest extends TestCase
{
    use RefreshDatabase;

    private array $p = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $kopi = Category::create(['name' => 'Kopi', 'slug' => 'kopi', 'is_active' => true]);
        $batik = Category::create(['name' => 'Batik', 'slug' => 'batik', 'is_active' => true]);
        foreach ([['Alfa', 0, $kopi], ['Beta', 3, $kopi], ['Gamma', 10, $batik]] as [$n, $stock, $c]) {
            $this->p[$n] = Product::create(['category_id' => $c->id, 'name' => $n, 'slug' => strtolower($n), 'description' => 'x', 'price' => 1, 'stock' => $stock, 'is_active' => true]);
        }
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
    }

    private function names(string $q): array
    {
        preg_match_all('#<p class="font-medium text-gray-800">([^<]+)</p>#', $this->get('/admin/stok?' . $q)->assertOk()->getContent(), $m);

        return $m[1];
    }

    private function stocks(): array
    {
        return Product::orderBy('name')->pluck('stock', 'name')->all();
    }

    private function ids(string ...$names): string
    {
        return collect($names)->map(fn ($n) => $this->p[$n]->id)->join(',');
    }

    public function test_page_has_selection_filters_and_sorting(): void
    {
        $html = $this->get('/admin/stok')->assertOk()->getContent();
        foreach (['x-data="bulkPicker"', 'aria-label="Pilih Alfa"', 'Stok: Semua', 'Kategori: Semua', 'Atur stok', 'Tambah stok', 'Kurangi stok', 'Baris per halaman'] as $needle) {
            $this->assertStringContainsString($needle, $html, $needle);
        }
        $this->assertSame(['Alfa', 'Beta', 'Gamma'], $this->names(''));
        $this->assertSame(['Gamma', 'Beta', 'Alfa'], $this->names('sort=stock&dir=desc'));
        $this->assertSame(['Beta'], $this->names('filter=low'));
        $this->assertSame(['Gamma'], $this->names('category=' . $this->p['Gamma']->category_id));
        $this->get('/admin/stok?filter=low&search=a')->assertSee('filter=empty&amp;search=a', false);
    }

    public function test_bulk_set_add_subtract(): void
    {
        $this->post(route('admin.stock.bulk'), ['action' => 'set', 'amount' => 7, 'ids' => $this->ids('Alfa', 'Beta')])->assertSessionHas('success', 'Stok 2 produk diatur menjadi 7.');
        $this->assertSame(['Alfa' => 7, 'Beta' => 7, 'Gamma' => 10], $this->stocks());
        $this->post(route('admin.stock.bulk'), ['action' => 'add', 'amount' => 5, 'ids' => $this->ids('Alfa', 'Gamma')]);
        $this->assertSame(['Alfa' => 12, 'Beta' => 7, 'Gamma' => 15], $this->stocks());
        $this->post(route('admin.stock.bulk'), ['action' => 'subtract', 'amount' => 10, 'ids' => $this->ids('Alfa', 'Beta', 'Gamma')]);
        $this->assertSame(['Alfa' => 2, 'Beta' => 0, 'Gamma' => 5], $this->stocks());
    }

    public function test_bulk_validation(): void
    {
        foreach ([['amount' => -1], ['amount' => 'x'], ['amount' => null], ['action' => 'drop']] as $bad) {
            $this->post(route('admin.stock.bulk'), $bad + ['action' => 'set', 'amount' => 1, 'ids' => $this->ids('Alfa')])->assertSessionHasErrors();
        }
        $this->assertSame(0, $this->p['Alfa']->fresh()->stock);
        $this->actingAs(User::factory()->create());
        $this->post(route('admin.stock.bulk'), ['action' => 'set', 'amount' => 1, 'ids' => $this->ids('Alfa')])->assertForbidden();
    }
}
