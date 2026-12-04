@props(['route', 'filters', 'options', 'perPage' => 20, 'placeholder' => 'Cari...'])
{{-- Kelas grid dinamis (agar ikut dibuat Tailwind): sm:grid-cols-1 sm:grid-cols-2 sm:grid-cols-3 sm:col-span-1 sm:col-span-2 sm:col-span-3 xl:grid-cols-[minmax(0,1fr)_repeat(1,190px)] xl:grid-cols-[minmax(0,1fr)_repeat(2,190px)] xl:grid-cols-[minmax(0,1fr)_repeat(3,190px)] --}}
{{-- Cari + filter pilihan (langsung diterapkan) + label filter aktif. $options: [key => [label, [value => nama]]] --}}
@php $keep = fn (array $values) => route($route, $values + ($perPage !== 20 ? ['per_page' => $perPage] : [])); @endphp
<form method="GET" action="{{ route($route) }}" class="space-y-3">
    @if($perPage !== 20)<input type="hidden" name="per_page" value="{{ $perPage }}">@endif
    <div class="grid sm:grid-cols-{{ max(1, count($options)) }} xl:grid-cols-[minmax(0,1fr)_repeat({{ count($options) }},190px)] gap-3">
        <x-search-field :placeholder="$placeholder" :value="$filters['search'] ?? ''" class="sm:col-span-{{ max(1, count($options)) }} xl:col-span-1" :clear-url="$keep(array_diff_key($filters, ['search' => 1]))" />
        @foreach($options as $key => [$label, $choices])
        <div>
            <label for="filter_{{ $key }}" class="sr-only">{{ $label }}</label>
            <select id="filter_{{ $key }}" name="{{ $key }}" class="select-admin" onchange="this.form.submit()">
                <option value="">{{ $label }}: Semua</option>
                @foreach($choices as $value => $name)<option value="{{ $value }}" @selected(($filters[$key] ?? null) === (string) $value)>{{ $name }}</option>@endforeach
            </select>
        </div>
        @endforeach
    </div>
    @if($filters)
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs text-gray-500">Filter aktif:</span>
        @foreach($filters as $key => $value)
        @php $chip = $key === 'search' ? '"' . $value . '"' : $options[$key][1][$value]; @endphp
        <a href="{{ $keep(array_diff_key($filters, [$key => 1])) }}" aria-label="Hapus filter {{ $chip }}" class="inline-flex items-center gap-1.5 max-w-full rounded-full bg-[var(--surface)] border border-[var(--sun)] px-3 py-1 text-xs font-semibold text-navy hover:border-[var(--navy)]"><span class="truncate">{{ $chip }}</span> <span aria-hidden="true">✕</span></a>
        @endforeach
        <a href="{{ $keep([]) }}" class="text-xs font-semibold text-gray-500 underline hover:text-navy">Reset</a>
    </div>
    @endif
</form>
