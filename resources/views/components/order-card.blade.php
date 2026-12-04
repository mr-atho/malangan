@props(['order'])
<article class="bg-white border-[1.5px] border-[var(--sun)] rounded-[28px] overflow-hidden">
    <header class="bg-[var(--surface)] px-5 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="font-display font-extrabold text-navy">{{ $order->order_number }}</p>
            <p class="text-sm text-gray-500">{{ $order->created_at->format('d M Y, H:i') }}</p>
        </div>
        <x-status-badge :status="$order->status">{{ $order->status_label }}</x-status-badge>
    </header>
    <ul class="px-5 sm:px-6 py-4 space-y-3">
        @foreach($order->items->take(3) as $item)
        <li class="flex items-center gap-3">
            <x-product-image class="w-14 h-14" :product="$item->product" :thumbnail="$item->product_thumbnail" />
            <div class="min-w-0 flex-1">
                <p class="font-semibold line-clamp-1">{{ $item->product_name }}</p>
                <p class="text-sm text-gray-500">{{ $item->quantity }} × Rp {{ number_format($item->price, 0, ',', '.') }}</p>
            </div>
        </li>
        @endforeach
    </ul>
    @if($order->items->count() > 3)<p class="px-5 sm:px-6 -mt-1 pb-3 text-sm text-gray-500">+{{ $order->items->count() - 3 }} produk lainnya</p>@endif
    <footer class="border-t border-[var(--sun)] px-5 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-sm text-gray-500">Total</p>
            <p class="font-display text-xl font-extrabold text-navy">Rp {{ number_format($order->total, 0, ',', '.') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <x-button :href="route('orders.show', $order->order_number)" variant="outline">Lihat Detail</x-button>
            <x-reorder-button :order="$order" />
        </div>
    </footer>
</article>
