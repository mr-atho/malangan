@props(['route', 'filters', 'perPage', 'options' => [20, 50, 100]])
<form method="GET" action="{{ route($route) }}" class="flex items-center gap-2 text-sm text-gray-500">
    @foreach($filters as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
    <label for="per_page">Baris per halaman</label>
    <select id="per_page" name="per_page" class="select-admin !w-24 !py-1.5" onchange="this.form.submit()">
        @foreach($options as $n)<option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>@endforeach
    </select>
</form>
