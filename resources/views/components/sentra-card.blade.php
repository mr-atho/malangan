@props(['place', 'info', 'href', 'rotate' => 0])
<a href="{{ $href }}" class="group flex items-center">
    <span class="relative z-10 shrink-0 w-28 h-28 rounded-3xl overflow-hidden border-4 border-white shadow-md bg-[#EEF6EA]">
        <svg viewBox="0 0 112 112" class="w-full h-full" aria-hidden="true">
            <g transform="rotate({{ $rotate }} 56 56)"><path d="M70 -5H120V50Q90 60 70 40Z" fill="#b5e3a5"/><path d="M-5 90Q30 60 56 84T117 76" stroke="#8fd0f5" stroke-width="11" fill="none"/><path d="M-5 30L117 62M34 -5L52 117M84 -5L70 117M-5 62L44 54" stroke="#fff" stroke-width="5"/></g>
            <path d="M56 78C42 60 38 54 38 46a18 18 0 1136 0c0 8-4 14-18 32Z" fill="var(--pin)"/><circle cx="56" cy="46" r="7" fill="#fff"/>
        </svg>
    </span>
    <span class="flex-1 -ml-5 pl-10 pr-5 py-4 bg-navy text-white rounded-r-2xl group-hover:brightness-90 transition">
        <strong class="block font-display font-extrabold uppercase">{{ $place }}</strong>
        @if($info)<span class="text-sm">{{ $info }}</span>@endif
    </span>
</a>
