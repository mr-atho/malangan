@props(['product', 'buttonClass' => 'btn-primary'])
{{-- Form tambah 1 produk ke keranjang. Atribut lain (mis. :class) diteruskan ke tombol. --}}
<form action="{{ route('cart.add') }}" method="POST">
    @csrf
    <input type="hidden" name="product_id" value="{{ $product->id }}">
    <input type="hidden" name="quantity" value="1">
    <button @disabled($product->stock < 1) {{ $attributes->merge(['class' => $buttonClass . ' disabled:opacity-60']) }}>{{ $product->stock < 1 ? 'Habis' : ($slot->isEmpty() ? '+ Keranjang' : $slot) }}</button>
</form>
