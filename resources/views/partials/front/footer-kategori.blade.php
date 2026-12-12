<ul class="mt-3 space-y-1 text-sm">
    @foreach ($kategoriFooter as $kat)
        <li>
            <a href="{{ route('front.products.index', ['kategori' => $kat->slug]) }}"
               wire:navigate
               class="footer-tautan inline-flex min-h-[44px] items-center">
                {{ $kat->nama() }}
            </a>
        </li>
    @endforeach
    <li>
        <a href="{{ route('front.products.index') }}" wire:navigate
           class="footer-tautan inline-flex min-h-[44px] items-center font-semibold">
            {{ __('site.catalog.view_all') }}
        </a>
    </li>
</ul>
