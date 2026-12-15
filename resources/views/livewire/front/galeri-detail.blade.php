<div>
    <div class="container-page py-8 lg:py-12">
        <nav class="part-no mb-5 flex flex-wrap items-center gap-x-2" aria-label="Breadcrumb">
            <a href="{{ route('front.home') }}" class="inline-flex min-h-[44px] items-center hover:text-accent-hover">{{ __('site.nav.home') }}</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('front.gallery') }}" class="inline-flex min-h-[44px] items-center hover:text-accent-hover">{{ __('site.nav.gallery') }}</a>
            <span aria-hidden="true">/</span>
            <span>{{ $product->category?->nama() }}</span>
        </nav>

        <header class="mx-auto max-w-4xl text-center">
            @if ($product->category?->nama())
                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-tech">{{ $product->category->nama() }}</p>
            @endif
            <h1 class="mt-2 text-3xl tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                {{ $product->judul() }}
            </h1>
            @if (filled($product->ringkasan()))
                <p class="mx-auto mt-4 max-w-2xl text-base leading-relaxed text-slate-600">
                    {{ $product->ringkasan() }}
                </p>
            @endif
        </header>

        <div class="mx-auto mt-8 max-w-4xl space-y-5">
            @foreach ($foto as $item)
                <figure class="overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
                    <img src="{{ $item->url('full') }}"
                         srcset="{{ $item->url('card') }} 640w, {{ $item->url('full') }} 1600w"
                         sizes="(min-width: 1024px) 896px, 95vw"
                         width="{{ $item->width ?: 1600 }}"
                         height="{{ $item->height ?: 1200 }}"
                         alt="{{ $item->alt() ?: $product->judul() }}"
                         @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                         decoding="async"
                         class="h-auto w-full object-cover">
                </figure>
            @endforeach
        </div>

        <div class="mt-8 flex justify-center">
            <a href="{{ route('front.gallery') }}" wire:navigate class="btn btn-outline">
                &larr; {{ __('site.nav.gallery') }}
            </a>
        </div>
    </div>
</div>
