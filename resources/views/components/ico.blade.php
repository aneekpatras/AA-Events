@props(['name'])
{{-- Small line-icon set (stroke = currentColor) --}}
<svg {{ $attributes->merge(['class' => 'size-6']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('coffee')<path d="M4 9h13v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5zM17 10h1.500a2.500 2.500 0 0 1 0 5H17M8 2v3M12 2v3"/>@break
        @case('sparkle')<path d="M12 3l1.800 5.200L19 10l-5.200 1.800L12 17l-1.800-5.200L5 10l5.200-1.800zM19 16l.8 2.200L22 19l-2.200.8L19 22l-.8-2.200L16 19l2.200-.8z"/>@break
        @case('menu')<path d="M7 3v8a2 2 0 0 0 2 2v8M7 3v6M11 3v6M17 21V3c-2 1-3 4-3 8h3"/>@break
        @case('venue')<path d="M3 11l9-7 9 7M5 10v10h14V10M10 20v-5h4v5"/>@break
        @case('pin')<path d="M12 21s7-6.200 7-11a7 7 0 0 0-14 0c0 4.800 7 11 7 11z"/><circle cx="12" cy="10" r="2.500"/>@break
        @default<circle cx="12" cy="12" r="8"/>
    @endswitch
</svg>
