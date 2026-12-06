<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\OrderStatusUpdatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminOrderCreateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Product $kopi;
    private Product $batik;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
        $cat = Category::create(['name' => 'Oleh', 'slug' => 'oleh', 'is_active' => true]);
        $this->kopi = Product::create(['category_id' => $cat->id, 'name' => 'Kopi Arjuno', 'slug' => 'kopi', 'description' => 'x', 'price' => 50000, 'stock' => 10, 'is_active' => true]);
        $this->batik = Product::create(['category_id' => $cat->id, 'name' => 'Batik Malang', 'slug' => 'batik', 'description' => 'x', 'price' => 150000, 'stock' => 2, 'is_active' => true]);
        $this->admin = User::factory()->create();
        $this->admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($this->admin);
    }

    private function payload(array $extra = []): array
    {
        return array_merge([
            'customer_type' => 'guest',
            'shipping_name' => 'Bu Sri',
            'shipping_phone' => '081234',
            'items' => [['product_id' => $this->kopi->id, 'quantity' => 2], ['product_id' => $this->batik->id, 'quantity' => 1]],
            'shipping_type' => 'pickup',
            'payment_method' => 'store',
            'discount_type' => 'amount',
        ], $extra);
    }

    public function test_form_lists_only_sellable_products(): void
    {
        $this->batik->update(['stock' => 0]);
        $this->get(route('admin.orders.index'))->assertSee(route('admin.orders.create'), false);
        $this->get(route('admin.orders.create'))->assertOk()->assertSee('Kopi Arjuno')->assertDontSee('Batik Malang');
    }

    public function test_guest_order_follows_flow_keeps_prices_and_records_discount(): void
    {
        $this->post(route('admin.orders.store'), $this->payload([
            'customer_email' => 'sri@example.com', 'discount_type' => 'percent', 'discount_value' => 10, 'discount_note' => 'pelanggan tetap',
        ]))->assertRedirect();

        $order = Order::with('items')->sole();
        $this->assertSame('pending', $order->status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertNull($order->user_id);
        $this->assertSame($this->admin->id, $order->created_by);
        $this->assertEquals(250000, $order->subtotal);
        $this->assertEquals(25000, $order->discount);
        $this->assertSame('pelanggan tetap', $order->discount_note);
        $this->assertEquals(225000, $order->total);
        $this->assertEquals([50000, 150000], $order->items->sortBy('price')->pluck('price')->map(fn ($p) => (float) $p)->values()->all());
        $this->assertSame(8, $this->kopi->fresh()->stock);
        $this->assertSame(1, $this->batik->fresh()->stock);

        Notification::assertSentTo(new AnonymousNotifiable, OrderPlacedNotification::class,
            fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'sri@example.com' && $channels === ['mail']);

        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('pelanggan tetap')->assertSee('Dibuat oleh admin');
    }

    public function test_paid_member_order_starts_processing_and_emails_member(): void
    {
        $member = User::factory()->create(['role' => 'customer']);
        $this->post(route('admin.orders.store'), $this->payload(['customer_type' => 'member', 'user_id' => $member->id, 'is_paid' => '1']))->assertRedirect();

        $order = Order::sole();
        $this->assertSame('processing', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame($member->id, $order->user_id);
        Notification::assertSentTo($member, OrderPlacedNotification::class);
        Notification::assertNotSentTo($this->admin, OrderPlacedNotification::class);
    }

    public function test_guest_without_email_gets_no_mail_and_status_change_reaches_guest_email(): void
    {
        $this->post(route('admin.orders.store'), $this->payload())->assertRedirect();
        Notification::assertNothingSent();

        Order::sole()->update(['customer_email' => 'tamu@example.com']);
        Order::sole()->changeStatus('processing');
        Notification::assertSentTo(new AnonymousNotifiable, OrderStatusUpdatedNotification::class);
    }

    public function test_rejects_overstock_discount_over_subtotal_and_discount_without_reason(): void
    {
        $this->post(route('admin.orders.store'), $this->payload(['items' => [['product_id' => $this->batik->id, 'quantity' => 3]]]))
            ->assertSessionHasErrors('items');
        $this->post(route('admin.orders.store'), $this->payload(['discount_value' => 999999, 'discount_note' => 'x']))
            ->assertSessionHasErrors('discount_value');
        $this->post(route('admin.orders.store'), $this->payload(['discount_value' => 5000]))
            ->assertSessionHasErrors('discount_note');
        $this->post(route('admin.orders.store'), $this->payload(['customer_type' => 'member']))
            ->assertSessionHasErrors('user_id');
        $this->post(route('admin.orders.store'), $this->payload(['shipping_type' => 'local']))
            ->assertSessionHasErrors(['shipping_address', 'shipping_postal_code']);

        $this->assertSame(0, Order::count());
        $this->assertSame(2, $this->batik->fresh()->stock);
    }

    public function test_shipping_update_keeps_discount_in_total(): void
    {
        $this->post(route('admin.orders.store'), $this->payload([
            'shipping_type' => 'outside', 'shipping_address' => 'Jl. A', 'shipping_city' => 'Surabaya', 'shipping_province' => 'Jatim', 'shipping_postal_code' => '60111',
            'discount_value' => 50000, 'discount_note' => 'promo',
        ]));
        $order = Order::sole();
        $this->patch(route('admin.orders.shipping', $order), ['shipping_cost' => 20000]);
        $this->assertEquals(250000 - 50000 + 20000, $order->fresh()->total);
    }

    public function test_create_account_option_makes_customer_and_invite_link_works_once(): void
    {
        $this->post(route('admin.orders.store'), $this->payload(['customer_email' => 'baru@example.com', 'create_account' => '1']))
            ->assertRedirect()->assertSessionHas('success');

        $user = User::where('email', 'baru@example.com')->sole();
        $order = Order::sole();
        $this->assertSame('customer', $user->fresh()->role);
        $this->assertSame('Bu Sri', $user->name);
        $this->assertSame('081234', $user->phone);
        $this->assertNull($user->email_verified_at);
        $this->assertSame($user->id, $order->user_id);
        $this->assertNull($order->customer_email);
        Notification::assertSentTo($user, \App\Notifications\AccountInviteNotification::class);
        Notification::assertSentTo($user, OrderPlacedNotification::class);

        $url = \App\Notifications\AccountInviteNotification::url($user);
        auth()->logout();
        $this->get($url)->assertOk()->assertSee('baru@example.com');
        $this->post($url, ['password' => 'Rahasia-123', 'password_confirmation' => 'Rahasia-123'])->assertRedirect(route('orders.index'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('Rahasia-123', $user->fresh()->password));

        auth()->logout();
        $this->get($url)->assertForbidden();
        $this->get($url . 'x')->assertForbidden();
    }

    public function test_create_account_needs_new_email(): void
    {
        $this->post(route('admin.orders.store'), $this->payload(['create_account' => '1']))->assertSessionHasErrors('customer_email');
        User::factory()->create(['email' => 'ada@example.com']);
        $this->post(route('admin.orders.store'), $this->payload(['customer_email' => 'ada@example.com', 'create_account' => '1']))
            ->assertSessionHasErrors('customer_email');
        $this->assertSame(0, Order::count());
    }

    public function test_customers_cannot_create_orders_as_admin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'customer']));
        $this->get(route('admin.orders.create'))->assertForbidden();
        $this->post(route('admin.orders.store'), $this->payload())->assertForbidden();
    }
}
