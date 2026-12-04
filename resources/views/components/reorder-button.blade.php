@props(['order', 'class' => 'btn-primary'])
<form action="{{ route('orders.reorder', $order->order_number) }}" method="POST">
    @csrf
    <button {{ $attributes->merge(['class' => $class]) }}>Pesan Lagi</button>
</form>
