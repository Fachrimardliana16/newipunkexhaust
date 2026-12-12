<div>
    <div class="container-page py-8 lg:py-12">

        <nav class="part-no mb-3 flex flex-wrap items-center gap-x-2" aria-label="Breadcrumb">
            <a href="{{ route('front.home') }}" wire:navigate class="inline-flex min-h-[44px] items-center hover:text-accent-hover">{{ __('site.nav.home') }}</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('front.products.index') }}" wire:navigate class="inline-flex min-h-[44px] items-center hover:text-accent-hover">{{ __('site.nav.products') }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ $kategori->nama() }}</span>
        </nav>

        <header class="max-w-3xl">
            <p class="part-no">01 / {{ __('site.nav.categories') }}</p>
            <h1 class="mt-2 text-3xl tracking-tight text-slate-900 sm:text-4xl">{{ $kategori->nama() }}</h1>

            <p class="mt-3 text-sm leading-relaxed text-slate-600 lg:text-base">{{ $deskripsi }}</p>

            <p class="tech mt-3 text-sm text-slate-500">
                {{ __('site.catalog.result_count', ['count' => $jumlah]) }}
            </p>
        </header>

        <div class="mt-8 flex flex-wrap items-center gap-3">
            <label class="label !mb-0" for="urut">{{ __('site.catalog.sort') }}</label>

            <select id="urut" class="field !w-auto !min-h-[44px]" wire:model.live="urut">
                <option value="terbaru">{{ __('site.catalog.sort_newest') }}</option>
                <option value="termurah">{{ __('site.catalog.sort_price_asc') }}</option>
                <option value="termahal">{{ __('site.catalog.sort_price_desc') }}</option>
                <option value="populer">{{ __('site.catalog.sort_popular') }}</option>
            </select>

            <a href="{{ route('front.products.index') }}" wire:navigate
               class="ml-auto inline-flex min-h-[44px] items-center text-sm font-semibold text-tech underline-offset-4 hover:underline">
                {{ __('site.catalog.view_all') }}
            </a>
        </div>

        @if ($produk->isEmpty())
            <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-8 text-center">
                <x-ikon name="search" :size="32" class="mx-auto text-slate-400" />
                <p class="mt-4 font-bold text-slate-900">{{ __('site.catalog.empty_category', ['kategori' => $kategori->nama()]) }}</p>
                <a href="{{ route('front.products.index') }}" wire:navigate class="btn btn-primary mt-4 inline-flex">
                    {{ __('site.catalog.title') }}
                </a>
            </div>
        @else
            <div class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-6">
                @foreach ($produk as $p)
                    <x-kartu-produk :produk="$p" :suka="$suka" />
                @endforeach
            </div>

            <div class="mt-8">
                {{ $produk->links() }}
            </div>
        @endif
    </div>
</div>
