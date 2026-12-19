@props([
    'directNavigation',
    'navigationGroups',
    'navCounts',
    'navCountLabels',
    'instance',
    'navigationLabel',
])

<nav
    class="commercial-sidebar-scroll mt-5 min-h-0 flex-1 space-y-1 overflow-x-hidden overflow-y-auto pb-3 pr-1"
    aria-label="{{ $navigationLabel }}"
>
    @foreach ($directNavigation as $item)
        @if (in_array($item['route'], ['commercial.index', 'commercial.salon-plan.index'], true))
            @include('components.commercial.partials.sidebar-navigation-link', [
                'item' => $item,
                'navCounts' => $navCounts,
                'navCountLabels' => $navCountLabels,
            ])
        @endif
    @endforeach

    @foreach ($navigationGroups as $group)
        <details
            class="group min-w-0 rounded-xl"
            data-sidebar-group="{{ $group['key'] }}"
            @if ($group['active']) open @endif
        >
            <summary
                id="commercial-nav-{{ $instance }}-{{ $group['key'] }}"
                aria-controls="commercial-nav-items-{{ $instance }}-{{ $group['key'] }}"
                class="flex min-w-0 cursor-pointer list-none items-center gap-2.5 rounded-xl px-2.5 py-2 text-sm font-semibold text-blue-100 transition hover:bg-white/10 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-300 [&::-webkit-details-marker]:hidden"
            >
                <x-admin.icon :name="$group['icon']" class="size-5 shrink-0" />
                <span class="min-w-0 flex-1 truncate">{{ $group['label'] }}</span>
                <svg class="size-4 shrink-0 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </summary>

            <div
                id="commercial-nav-items-{{ $instance }}-{{ $group['key'] }}"
                class="ml-3 mt-1 min-w-0 space-y-0.5 border-l border-white/15 pl-2"
            >
                @foreach ($group['items'] as $item)
                    @include('components.commercial.partials.sidebar-navigation-link', [
                        'item' => $item,
                        'navCounts' => $navCounts,
                        'navCountLabels' => $navCountLabels,
                    ])
                @endforeach
            </div>
        </details>
    @endforeach

    @foreach ($directNavigation as $item)
        @if (! in_array($item['route'], ['commercial.index', 'commercial.salon-plan.index'], true))
            @include('components.commercial.partials.sidebar-navigation-link', [
                'item' => $item,
                'navCounts' => $navCounts,
                'navCountLabels' => $navCountLabels,
            ])
        @endif
    @endforeach
</nav>
