@props(['id', 'name', 'disabled' => false])
<td class="p-0">
    @unless($disabled)
    <label class="flex items-center justify-center w-12 h-16 cursor-pointer">
        <input type="checkbox" :checked="has({{ (int) $id }})" @click="pick($event, {{ (int) $id }})" aria-label="Pilih {{ $name }}" class="w-[18px] h-[18px] rounded">
    </label>
    @endunless
</td>
