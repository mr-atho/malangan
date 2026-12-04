<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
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

    public function show(Order $order)
    {
        $order->load('items.product.category', 'user');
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
            $updates['total'] = $order->subtotal + $request->shipping_cost;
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
