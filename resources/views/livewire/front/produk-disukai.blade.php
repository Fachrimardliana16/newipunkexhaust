<div>
    <div class="container-page py-8 lg:py-12">

        <nav class="part-no mb-3 flex flex-wrap items-center gap-x-2" aria-label="Breadcrumb">
            <a href="{{ route('front.home') }}" wire:navigate class="inline-flex min-h-[44px] items-center hover:text-accent-hover">{{ __('site.nav.home') }}</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('front.products.index') }}" wire:navigate class="inline-flex min-h-[44px] items-center hover:text-accent-hover">{{ __('site.nav.products') }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ __('site.product.liked') }}</span>
        </nav>

        <header class="max-w-3xl">
            <p class="part-no">01 / {{ __('site.liked.eyebrow') }}</p>
            <h1 class="mt-2 text-3xl tracking-tight text-slate-900 sm:text-4xl">{{ __('site.product.liked') }}</h1>

            <p class="mt-3 text-sm leading-relaxed text-slate-600 lg:text-base">{{ __('site.liked.subtitle') }}</p>

            <p class="tech mt-3 text-sm text-slate-500" aria-live="polite">
                {{ __('site.liked.count', ['count' => $daftar->total()]) }}
            </p>
        </header>

        @if ($daftar->isEmpty())
            <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-8 text-center sm:p-12">
                <x-ikon name="heart" :size="32" class="mx-auto text-slate-400" />
                <p class="mt-4 text-lg font-bold text-slate-900">{{ __('site.liked.empty') }}</p>
                <p class="mx-auto mt-1 max-w-xl text-sm text-slate-600">{{ __('site.liked.empty_hint') }}</p>

                <a href="{{ route('front.products.index') }}" wire:navigate class="btn btn-primary mt-5 inline-flex">
                    {{ __('site.liked.browse') }}
                </a>
            </div>
        @else
            <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-6">
                @foreach ($daftar as $produk)
                    <x-kartu-produk :produk="$produk" :suka="$suka" />
                @endforeach
            </div>

            <div class="mt-8">
                {{ $daftar->links() }}
            </div>
        @endif
    </div>
</div>
