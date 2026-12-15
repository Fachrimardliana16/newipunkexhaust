@component('mail::message')
# {{ $subjek }}

{!! nl2br(e($isi)) !!}

@if ($produk)
@component('mail::panel')
@if ($foto)
![{{ $produk->judul() }}]({{ url($foto->url('card')) }})
@endif

**{{ $produk->judul() }}**
@if ($produk->category?->nama())
{{ $produk->category->nama() }}
@endif
@if ($harga !== null)
**{{ dolar($harga) }}**
@endif
@endcomponent

@component('mail::button', ['url' => $urlProduk])
View product
@endcomponent
@endif

{{ $toko->teks('site_name', 'Ipunk Exhaust') }}
@endcomponent
