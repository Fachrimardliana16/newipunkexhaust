<div>
    <div class="container-page py-8 lg:py-12">
        <nav class="part-no mb-5 flex flex-wrap items-center gap-x-2" aria-label="Breadcrumb">
            <a href="{{ route('front.home') }}" class="inline-flex min-h-[44px] items-center hover:text-accent-hover">{{ __('site.nav.home') }}</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('front.gallery') }}" class="inline-flex min-h-[44px] items-center hover:text-accent-hover">{{ __('site.nav.gallery') }}</a>
            @if (filled($galeri->category))
                <span aria-hidden="true">/</span>
                <span>{{ $galeri->category }}</span>
            @endif
        </nav>

        <header class="mx-auto max-w-4xl text-center">
            @if (filled($galeri->category))
                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-tech">{{ $galeri->category }}</p>
            @endif
            <h1 class="mt-2 text-3xl tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                {{ $galeri->title }}
            </h1>
            @if (filled($galeri->description))
                <p class="mx-auto mt-4 max-w-2xl text-base leading-relaxed text-slate-600">
                    {{ $galeri->description }}
                </p>
            @endif
        </header>

        <figure class="mx-auto mt-8 max-w-4xl overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
            <img src="{{ $galeri->url('full') }}"
                 srcset="{{ $galeri->url('card') }} 640w, {{ $galeri->url('full') }} 1600w"
                 sizes="(min-width: 1024px) 896px, 95vw"
                 width="{{ $galeri->width ?: 1600 }}"
                 height="{{ $galeri->height ?: 1200 }}"
                 alt="{{ $galeri->alt_text ?: $galeri->title }}"
                 fetchpriority="high" decoding="async"
                 class="h-auto w-full object-cover">
        </figure>

        <div class="mt-8 flex justify-center">
            <a href="{{ route('front.gallery') }}" wire:navigate class="btn btn-outline">
                &larr; {{ __('site.nav.gallery') }}
            </a>
        </div>
    </div>
</div>
