{{-- Tombol tambah ke keranjang pada kartu katalog.

     Tombol ini berada di atas lapisan tautan kartu (z-10), jadi menekannya
     menambah barang, bukan membuka halaman produk.

     Tata letak: lebar penuh, tinggi sentuh 44px. Dulu kotak 40px di sisi harga;
     karena kartu dua kolom di ponsel sempit, tombol itu mengambil ruang
     horizontal sehingga harga (kini dolar, "$257.35") terpotong.

     Umpan balik sengaja TIDAK memesan tinggi tetap. Versi sebelumnya selalu
     menyisakan satu baris kosong di bawah tombol pada setiap kartu, dan itu
     menambah tinggi kartu tanpa alasan — kartu terlihat renggang dan tidak
     seimbang. Sekarang baris itu hanya ada bila memang ada pesan. --}}
<div class="flex flex-col gap-1">
    <button type="button"
            wire:click="tambah"
            wire:loading.attr="disabled"
            wire:target="tambah"
            aria-label="{{ __('site.product.add_to_cart') }}"
            title="{{ __('site.product.add_to_cart') }}"
            class="btn btn-primary w-full">

        <span wire:loading.remove wire:target="tambah" class="flex min-w-0 items-center justify-center gap-1.5">
            <x-ikon name="plus" :size="16" class="flex-none" />
            <span class="text-center text-xs font-bold leading-tight sm:text-[length:var(--t-xs)]">
                {{ __('site.product.add_to_cart') }}
            </span>
        </span>
        <span wire:loading wire:target="tambah" class="tech text-xs">…</span>
    </button>

    @if ($pesanKunci !== '' || $jumlahDiKeranjang > 0)
        {{-- Umpan balik singkat. Pembaca layar membacanya karena aria-live. --}}
        <span aria-live="polite" class="tech text-[length:var(--t-2xs)] leading-none
            {{ $nada === 'danger' ? 'text-danger' : 'text-ok' }}">
            @if ($pesanKunci !== '')
                {{ __($pesanKunci) }}
            @else
                {{ $jumlahDiKeranjang }} {{ __('site.cart.in_cart') }}
            @endif
        </span>
    @endif
</div>
