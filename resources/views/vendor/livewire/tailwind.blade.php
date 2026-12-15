@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $paginator */

    // Livewire mengisi path paginator dengan request()->path() tanpa garis
    // miring awal (mis. "admin/pesanan"). Di halaman bertingkat, href relatif
    // itu diselesaikan peramban menjadi /admin/admin/pesanan?page=2 → 404.
    // Bangun ulang URL dari path asli dengan garis miring awal.
    $pathHalaman = '/'.ltrim(\Livewire\Livewire::originalPath(), '/');
    $urlHalaman = function (?string $url) use ($pathHalaman): ?string {
        if ($url === null) {
            return null;
        }

        $query = parse_url($url, PHP_URL_QUERY);

        return $pathHalaman.($query ? '?'.$query : '');
    };
@endphp

{{--
    Pagination memakai <a href>, bukan tombol wire:click.

    Tombol hanya dapat dipakai setelah JavaScript berjalan, tidak dapat dibuka
    di tab baru, dan tidak ditemukan perayap sebagai tautan. Halaman katalog
    tetap dapat dijelajahi mesin pencari lewat sitemap, tetapi halaman kedua
    dan seterusnya tidak pernah punya jalur masuk. Tautan biasa menyelesaikan
    ketiganya tanpa mengorbankan navigasi Livewire: `wire:navigate` membuat
    perpindahan tetap ringan setelah JavaScript aktif.
--}}
<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between gap-3">
            <div class="flex flex-1 justify-between gap-2 sm:hidden">
                @if ($paginator->onFirstPage())
                    <span class="btn btn-outline flex-1 opacity-50" aria-disabled="true">
                        {!! __('pagination.previous') !!}
                    </span>
                @else
                    <a href="{{ $urlHalaman($paginator->previousPageUrl()) }}" rel="prev" wire:navigate
                       class="btn btn-outline flex-1">
                        {!! __('pagination.previous') !!}
                    </a>
                @endif

                @if ($paginator->hasMorePages())
                    <a href="{{ $urlHalaman($paginator->nextPageUrl()) }}" rel="next" wire:navigate
                       class="btn btn-outline flex-1">
                        {!! __('pagination.next') !!}
                    </a>
                @else
                    <span class="btn btn-outline flex-1 opacity-50" aria-disabled="true">
                        {!! __('pagination.next') !!}
                    </span>
                @endif
            </div>

            <div class="hidden flex-1 items-center justify-between sm:flex">
                <p class="text-sm text-slate-600">
                    <span>{!! __('Showing') !!}</span>
                    <span class="font-semibold text-slate-900">{{ $paginator->firstItem() }}</span>
                    <span>{!! __('to') !!}</span>
                    <span class="font-semibold text-slate-900">{{ $paginator->lastItem() }}</span>
                    <span>{!! __('of') !!}</span>
                    <span class="font-semibold text-slate-900">{{ $paginator->total() }}</span>
                    <span>{!! __('results') !!}</span>
                </p>

                <div class="flex items-center gap-1">
                    @if ($paginator->onFirstPage())
                        <span class="btn btn-outline px-0 w-11 opacity-50" aria-disabled="true"
                              aria-label="{{ __('pagination.previous') }}">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    @else
                        <a href="{{ $urlHalaman($paginator->previousPageUrl()) }}" rel="prev" wire:navigate
                           class="btn btn-outline px-0 w-11"
                           aria-label="{{ __('pagination.previous') }}">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    @endif

                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center text-sm text-slate-500" aria-disabled="true">
                                {{ $element }}
                            </span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                <span wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}">
                                    @if ($page == $paginator->currentPage())
                                        <span aria-current="page"
                                              class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[var(--r-btn)] border border-accent bg-accent px-3 text-sm font-bold text-white">
                                            {{ $page }}
                                        </span>
                                    @else
                                        <a href="{{ $urlHalaman($url) }}" wire:navigate
                                           class="btn btn-outline px-0 w-11"
                                           aria-label="{{ __('Go to page :page', ['page' => $page]) }}">
                                            {{ $page }}
                                        </a>
                                    @endif
                                </span>
                            @endforeach
                        @endif
                    @endforeach

                    @if ($paginator->hasMorePages())
                        <a href="{{ $urlHalaman($paginator->nextPageUrl()) }}" rel="next" wire:navigate
                           class="btn btn-outline px-0 w-11"
                           aria-label="{{ __('pagination.next') }}">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    @else
                        <span class="btn btn-outline px-0 w-11 opacity-50" aria-disabled="true"
                              aria-label="{{ __('pagination.next') }}">
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                            </svg>
                        </span>
                    @endif
                </div>
            </div>
        </nav>
    @endif
</div>
