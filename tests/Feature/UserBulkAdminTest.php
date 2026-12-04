<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserBulkAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = $this->user(['role' => 'admin', 'name' => 'Bos']);
        $this->actingAs($this->admin);
    }

    private function user(array $data = []): User
    {
        $user = User::factory()->create();
        $user->forceFill($data + ['role' => 'customer'])->save();

        return $user;
    }

    private function withOrder(User $user): User
    {
        Order::create(['order_number' => 'O' . $user->id, 'user_id' => $user->id, 'status' => 'pending', 'subtotal' => 1, 'shipping_cost' => 0, 'total' => 1, 'payment_method' => 'transfer', 'payment_status' => 'unpaid', 'shipping_name' => 'a', 'shipping_phone' => '1', 'shipping_address' => 'a', 'shipping_city' => 'a', 'shipping_province' => 'a', 'shipping_postal_code' => '1', 'shipping_type' => 'local']);

        return $user;
    }

    private function bulk(string $action, array $users = [], array $extra = [])
    {
        return $this->post(route('admin.users.bulk'), $extra + ['action' => $action, 'ids' => array_map(fn ($u) => $u->id, $users)]);
    }

    public function test_bulk_delete_protects_important_accounts(): void
    {
        $spam = $this->user();
        Cart::create(['user_id' => $spam->id]);
        $buyer = $this->withOrder($this->user());
        $other = $this->user(['role' => 'admin']);
        $this->bulk('delete', [$spam, $buyer, $other, $this->admin])->assertSessionHas('success', '1 pengguna dihapus. 3 dilewati.');
        $this->assertModelMissing($spam);
        $this->assertSame(0, Cart::count());
        foreach ([$buyer, $other, $this->admin] as $u) {
            $this->assertModelExists($u);
        }
    }

    public function test_bulk_verify_and_roles(): void
    {
        $a = $this->user(['email_verified_at' => null]);
        $b = $this->user();
        $this->bulk('make_admin', [$a, $b])->assertSessionHas('success', '1 pengguna diperbarui. 1 dilewati.');
        $this->assertSame(['customer', 'admin'], [$a->fresh()->role, $b->fresh()->role]);
        $this->bulk('verify', [$a]);
        $this->assertNotNull($a->fresh()->email_verified_at);
        $this->bulk('make_customer', [$b, $this->admin]);
        $this->assertSame(['customer', 'admin'], [$b->fresh()->role, $this->admin->fresh()->role]);
    }

    public function test_delete_matching_follows_filter_and_count(): void
    {
        $spam = collect(range(1, 25))->map(fn () => $this->user(['email_verified_at' => null]));
        $good = $this->user();
        $this->get(route('admin.users.index', ['verified' => 0, 'orders' => 0, 'per_page' => 50]))->assertOk()->assertSee('Pilih')->assertDontSee($good->email);
        $this->bulk('delete_matching', [], ['verified' => '0', 'confirm_count' => 24])->assertSessionHas('error');
        $this->assertSame(27, User::count());
        $this->bulk('delete_matching', [], ['verified' => '0', 'confirm_count' => 25])->assertSessionHas('success', '25 pengguna dihapus.');
        $this->assertModelExists($good);
        $this->assertSame(2, User::count());
    }

    public function test_csv_ids_and_vanished_last_page(): void
    {
        $users = collect(range(1, 25))->map(fn () => $this->user());
        $this->from('/admin/users?page=2')->post(route('admin.users.bulk'), ['action' => 'delete', 'ids' => $users->pluck('id')->join(',')])
            ->assertRedirect('/admin/users?page=2')->assertSessionHas('success', '25 pengguna dihapus.')->assertSessionHas('bulk_done', true);
        $this->get('/admin/users?page=2')->assertRedirect();
        $this->followingRedirects()->get('/admin/users?page=2')->assertOk()->assertSee('Bos');
        $this->post(route('admin.users.bulk'), ['action' => 'delete', 'ids' => 'a,b'])->assertSessionHasErrors('ids.0');
        $this->post(route('admin.users.bulk'), ['action' => 'delete', 'ids' => ''])->assertSessionHasErrors('ids');
    }

    public function test_validation_and_access(): void
    {
        $this->bulk('delete')->assertSessionHasErrors('ids');
        $this->bulk('ngawur', [$this->admin])->assertSessionHasErrors('action');
        $this->get('/admin/users?search[]=x&role[]=y')->assertOk();
        $this->actingAs($this->user());
        $this->bulk('delete', [$this->admin])->assertForbidden();
    }

    public function test_toggle_role_and_safe_confirm_markup(): void
    {
        $u = $this->user(['name' => "');alert(1);//"]);
        $html = $this->get(route('admin.users.show', $u))->assertOk()->getContent();
        $this->assertStringNotContainsString("confirm('Hapus pengguna &#039;", $html);
        $this->assertSame(0, preg_match('/on(click|submit)="[^"]*alert\(1\)/', $html));
        $this->patch(route('admin.users.toggle-role', $u));
        $this->assertSame('admin', $u->fresh()->role);
    }

    public function test_prune_command(): void
    {
        $old = $this->user(['email_verified_at' => null, 'created_at' => now()->subDays(8)]);
        $new = $this->user(['email_verified_at' => null]);
        $verified = $this->user(['created_at' => now()->subDays(30)]);
        $buyer = $this->withOrder($this->user(['email_verified_at' => null, 'created_at' => now()->subDays(30)]));
        $admin = $this->user(['role' => 'admin', 'email_verified_at' => null, 'created_at' => now()->subDays(30)]);
        $this->artisan('users:prune-unverified --dry-run')->expectsOutput('1 akun akan dihapus.')->assertSuccessful();
        $this->assertModelExists($old);
        $this->artisan('users:prune-unverified')->expectsOutput('1 akun dihapus.')->assertSuccessful();
        $this->assertModelMissing($old);
        foreach ([$new, $verified, $buyer, $admin] as $u) {
            $this->assertModelExists($u);
        }
        $this->artisan('users:prune-unverified --days=0')->assertFailed();
    }
}
