@props(['product' => null, 'size' => 'size-12'])

<span {{ $attributes->class([$size, 'inline-grid shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-slate-400']) }}>
    @if ($product?->display_image_url)
        <img src="{{ $product->display_image_url }}" alt="{{ $product->name }}" loading="lazy" class="h-full w-full object-cover">
    @else
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" class="size-5">
            <path d="M4 7.5A1.5 1.5 0 0 1 5.5 6h13A1.5 1.5 0 0 1 20 7.5v9a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 16.5v-9Z" stroke="currentColor" stroke-width="1.6"/>
            <path d="m5 16 4.1-4.1a1.3 1.3 0 0 1 1.84 0L13 14l1.5-1.5a1.3 1.3 0 0 1 1.84 0L20 16" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="9" cy="9.5" r="1.2" fill="currentColor"/>
        </svg>
    @endif
</span>
