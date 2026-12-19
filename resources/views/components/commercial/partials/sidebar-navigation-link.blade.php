<div class="relative min-w-0">
    <a
        href="{{ route($item['route']) }}"
        @class([
            'flex min-w-0 items-center gap-2.5 rounded-xl px-2.5 py-2 text-sm font-medium transition',
            'bg-white/15 text-white shadow-sm' => $item['active'],
            'text-blue-100 hover:bg-white/10 hover:text-white' => ! $item['active'],
        ])
        @if ($item['active']) aria-current="page" @endif
    >
        <x-admin.icon :name="$item['icon']" class="size-5 shrink-0" />
        <span class="min-w-0 truncate">{{ $item['label'] }}</span>
    </a>
    @if (($navCounts[$item['route']] ?? 0) > 0)
        <span
            class="pointer-events-none absolute right-3 top-1/2 min-w-5 -translate-y-1/2 rounded-full bg-red-500 px-1.5 py-0.5 text-center text-[11px] font-bold leading-4 text-white"
            data-nav-count="{{ $item['route'] }}"
        >
            {{ $navCounts[$item['route']] > 99 ? '99+' : $navCounts[$item['route']] }}<span class="sr-only"> {{ $navCountLabels[$item['route']] }}</span>
        </span>
    @endif
</div>
