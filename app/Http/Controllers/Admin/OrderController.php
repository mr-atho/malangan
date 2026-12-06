<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOrderRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Notifications\AccountInviteNotification;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Support\Search;
use App\Support\Sort;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with('user');
        $status = $request->query('status');
        if (is_string($status) && isset(Order::STATUSES[$status])) {
            $query->where('status', $status);
        }
        // Cari nomor pesanan, nama/HP penerima, atau nama/email akun pemesan.
        if ($term = Search::term($request)) {
            $query->where(function ($q) use ($term) {
                Search::where($q, 'order_number', $term);
                Search::orWhere($q, 'shipping_name', $term);
                Search::orWhere($q, 'shipping_phone', $term);
                Search::orWhere($q, 'customer_email', $term);
                $q->orWhereHas('user', fn ($u) => Search::orWhere(Search::where($u, 'name', $term), 'email', $term));
            });
        }
        [$sort, $dir] = Sort::apply($query, $request, ['number' => 'order_number', 'customer' => 'shipping_name', 'total' => 'total', 'status' => 'status', 'date' => 'created_at']);
        $orders = $query->paginate(20)->withQueryString();
        return view('admin.orders.index', compact('orders', 'sort', 'dir'));
    }

    public function bulk(Request $request)
    {
        if (is_string($request->input('ids'))) {
            $request->merge(['ids' => array_values(array_filter(explode(',', $request->input('ids')), fn ($id) => $id !== ''))]);
        }
        $data = $request->validate([
            'action' => 'required|in:' . implode(',', array_keys(Order::STATUSES)),
            'ids' => 'required|array|max:200',
            'ids.*' => 'integer',
        ], ['ids.required' => 'Pilih minimal satu pesanan.', 'ids.max' => 'Maksimal 200 pesanan sekali proses.']);

        $orders = Order::with('user')->whereIn('id', $data['ids'])->get();
        $done = $orders->filter(fn (Order $order) => $order->changeStatus($data['action']))->count();
        $skipped = count(array_unique($data['ids'])) - $done;

        return back()->with($done ? 'success' : 'error', "{$done} pesanan diubah ke " . Order::STATUSES[$data['action']] . '.' . ($skipped ? " {$skipped} dilewati karena statusnya sudah sama." : ''))->with('bulk_done', $done > 0);
    }

    public function create()
    {
        $products = Product::where('is_active', true)->where('stock', '>', 0)->orderBy('name')
            ->get(['id', 'name', 'price', 'stock'])
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'price' => (float) $p->price, 'stock' => $p->stock]);
        $customers = User::where('role', 'customer')->orderBy('name')->get(['id', 'name', 'email', 'phone']);

        return view('admin.orders.create', compact('products', 'customers'));
    }

    /** Pesanan dari admin (pembeli di toko, WhatsApp): alurnya sama dengan checkout, harga asli tetap, diskon dicatat terpisah. */
    public function store(StoreOrderRequest $request)
    {
        $data = $request->validated();
        $member = $data['customer_type'] === 'member' ? User::find($data['user_id']) : null;
        $pickup = $data['shipping_type'] === 'pickup';

        $newAccount = ! $member && $data['create_account'];

        $order = DB::transaction(function () use ($data, &$member, $pickup, $newAccount, $request) {
            $quantities = collect($data['items'])->pluck('quantity', 'product_id');
            $products = Product::whereIn('id', $quantities->keys())->lockForUpdate()->get()->keyBy('id');

            $errors = [];
            foreach ($quantities as $id => $qty) {
                $product = $products[$id];
                if (! $product->is_active) {
                    $errors[] = "\"{$product->name}\" sedang nonaktif.";
                } elseif ($product->stock < $qty) {
                    $errors[] = "Stok \"{$product->name}\" tinggal {$product->stock}.";
                }
            }
            if ($errors) {
                throw ValidationException::withMessages(['items' => $errors]);
            }

            $subtotal = $quantities->map(fn ($qty, $id) => (float) $products[$id]->price * $qty)->sum();
            $value = (float) ($data['discount_value'] ?? 0);
            $discount = round($data['discount_type'] === 'percent' ? $subtotal * $value / 100 : $value);
            if ($discount > $subtotal) {
                throw ValidationException::withMessages(['discount_value' => 'Diskon tidak boleh melebihi subtotal (Rp ' . number_format($subtotal, 0, ',', '.') . ').']);
            }
            $shipping = $pickup ? 0 : (float) ($data['shipping_cost'] ?? 0);

            // Akun baru tanpa password yang diketahui siapa pun; pembeli membuatnya lewat email undangan.
            if ($newAccount) {
                $member = User::create([
                    'name' => $data['shipping_name'],
                    'email' => $data['customer_email'],
                    'phone' => $data['shipping_phone'],
                    'password' => Hash::make(Str::random(40)),
                ]);
            }

            $order = Order::create([
                'order_number' => 'MLG-' . strtoupper(Str::random(8)),
                'user_id' => $member?->id,
                'customer_email' => $member ? null : ($data['customer_email'] ?? null),
                'created_by' => $request->user()->id,
                // Alur status sama dengan checkout; yang sudah dibayar langsung masuk Diproses.
                'status' => $data['is_paid'] ? 'processing' : 'pending',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'discount_note' => $discount > 0 ? $data['discount_note'] : null,
                'shipping_cost' => $shipping,
                'total' => Order::totalFor($subtotal, $discount, $shipping),
                'payment_method' => $data['payment_method'],
                'payment_status' => $data['is_paid'] ? 'paid' : 'unpaid',
                'paid_at' => $data['is_paid'] ? now() : null,
                'shipping_type' => $data['shipping_type'],
                'shipping_name' => $data['shipping_name'],
                'shipping_phone' => $data['shipping_phone'],
                'shipping_address' => $pickup ? 'Ambil di Toko' : $data['shipping_address'],
                'shipping_city' => $pickup ? 'Malang' : $data['shipping_city'],
                'shipping_province' => $pickup ? 'Jawa Timur' : $data['shipping_province'],
                'shipping_postal_code' => $pickup ? '-' : $data['shipping_postal_code'],
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($quantities as $id => $qty) {
                $product = $products[$id];
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_thumbnail' => $product->thumbnail,
                    'quantity' => $qty,
                    'price' => $product->price,
                    'subtotal' => (float) $product->price * $qty,
                ]);
                $product->decrement('stock', $qty);
            }

            return $order;
        });

        if ($newAccount) {
            $member->notify(new AccountInviteNotification);
        }
        $order->load('items', 'user');
        $order->notifyCustomer(new OrderPlacedNotification($order));
        User::where('role', 'admin')->whereKeyNot($request->user()->id)
            ->each(fn ($admin) => $admin->notify(new OrderPlacedNotification($order)));

        return redirect()->route('admin.orders.show', $order)->with('success', 'Pesanan ' . $order->order_number . ' dibuat.' . ($newAccount ? ' Akun untuk ' . $member->email . ' dibuat; tautan pembuatan password dikirim ke email tersebut.' : ''));
    }

    public function show(Order $order)
    {
        $order->load('items.product.category', 'user', 'creator');
        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate(['status' => 'required|in:pending,processing,shipped,delivered,cancelled']);

        $order->changeStatus($request->status);

        return back()->with('success', 'Status pesanan diperbarui!');
    }

    public function updateShipping(Request $request, Order $order)
    {
        $request->validate([
            'shipping_cost'   => 'nullable|numeric|min:0',
            'courier'         => 'nullable|string|max:50',
            'tracking_number' => 'nullable|string|max:100',
        ]);

        $updates = [];

        if ($request->filled('shipping_cost')) {
            $updates['shipping_cost'] = $request->shipping_cost;
            $updates['total'] = Order::totalFor((float) $order->subtotal, (float) $order->discount, (float) $request->shipping_cost);
        }

        if ($request->filled('courier')) {
            $updates['courier'] = $request->courier;
        }

        if ($request->filled('tracking_number')) {
            $updates['tracking_number'] = $request->tracking_number;
        }

        $order->update($updates);

        return back()->with('success', 'Informasi pengiriman diperbarui!');
    }
}
