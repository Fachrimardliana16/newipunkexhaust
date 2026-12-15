<div class="beranda-home">

    {{-- 00 / HERO — gambar penuh satu section dengan slider dari data admin. --}}
    @include('partials.front.hero', [
        'slides' => $slides,
        'unggulan' => $unggulan,
        'angka' => $angka,
        'toko' => $toko,
    ])

    {{-- 01 / TENTANG — foto produk asli, deskripsi toko, tiga jaminan. --}}
    @include('partials.front.about-home', [
        'unggulan' => $unggulan,
        'toko' => $toko,
    ])

    {{-- 02 / KATALOG — delapan produk unggulan, chip kategori, pencarian. --}}
    @include('partials.front.listing-tab', [
        'unggulan' => $unggulan,
        'kategori' => $kategori,
        'suka' => $suka,
    ])

    {{-- 03 / GALERI — data galeri mandiri yang dikelola dari menu admin Gallery. --}}
    @include('partials.front.community-showcase', [
        'galeri' => $galeri,
    ])

    {{-- 04 / PROSES PESAN. --}}
    @include('partials.front.langkah-pesan', ['toko' => $toko])

    {{-- 05 / LAYANAN BENGKEL. --}}
    @include('partials.front.layanan-bengkel', ['toko' => $toko])

    {{-- 06 / KUNJUNGI WORKSHOP — alamat, jam, dan kanal kontak yang terisi. --}}
    @include('partials.front.contact-home', ['toko' => $toko])

    {{-- 07 / FAQ — pertanyaan yang benar-benar dikelola dari panel. --}}
    @include('partials.front.faq-beranda', ['faq' => $faq])

</div>
