<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use Illuminate\Http\Request;
use App\Support\Search;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $status = is_string($status) && isset(Order::STATUSES[$status]) ? $status : '';

        $orders = Order::where('user_id', auth()->id())
            ->when($status, fn ($q) => $q->where('status', $status))
            // Cari nomor pesanan atau nama produk yang pernah dipesan.
            ->when($term = Search::term($request), fn ($q) => $q->where(fn ($w) => $w
                ->tap(fn ($w) => Search::where($w, 'order_number', $term))
                ->orWhereHas('items', fn ($i) => Search::where($i, 'product_name', $term))))
            ->with('items.product.category')->latest()->paginate(10)->withQueryString();

        return view('orders.index', ['orders' => $orders, 'status' => $status, 'term' => $term]);
    }

    public function show(string $orderNumber)
    {
        $order = $this->findOwn($orderNumber);

        return view('orders.show', compact('order'));
    }

    /** Masukkan lagi produk pesanan lama ke keranjang, dengan harga dan stok saat ini. */
    public function reorder(string $orderNumber)
    {
        $order = $this->findOwn($orderNumber);
        $added = 0;
        $notes = [];

        DB::transaction(function () use ($order, &$added, &$notes) {
            $cart = Cart::firstOrCreate(['user_id' => auth()->id()]);

            foreach ($order->items as $item) {
                $product = $item->product;
                $cartItem = $product ? $cart->items()->where('product_id', $product->id)->first() : null;
                $room = $product && $product->is_active ? max(0, $product->stock - ($cartItem->quantity ?? 0)) : 0;
                $quantity = min($item->quantity, $room);

                if ($quantity < 1) {
                    $inCart = $cartItem && $product->is_active && $product->stock > 0;
                    $notes[] = $item->product_name . ($inCart ? ' sudah ada di keranjang sebanyak stok yang tersedia' : ' tidak tersedia');
                    continue;
                }
                if ($quantity < $item->quantity) {
                    $notes[] = $item->product_name . " hanya bisa ditambah {$quantity}";
                }

                $cartItem
                    ? $cartItem->update(['quantity' => $cartItem->quantity + $quantity, 'price' => $product->price])
                    : $cart->items()->create(['product_id' => $product->id, 'quantity' => $quantity, 'price' => $product->price]);
                $added++;
            }
        });

        $detail = $notes ? ' ' . implode('; ', $notes) . '.' : '';

        return $added
            ? redirect()->route('cart.index')->with('success', 'Produk pesanan lama sudah masuk keranjang.' . $detail)
            : back()->with('error', 'Tidak ada produk yang bisa ditambahkan.' . $detail);
    }

    private function findOwn(string $orderNumber): Order
    {
        return Order::where('order_number', $orderNumber)
            ->where('user_id', auth()->id())
            ->with('items.product.category')
            ->firstOrFail();
    }
}
