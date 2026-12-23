{{--
    Email to the buyer — one template for every order stage.

    Stage 1 (dibuat)   : thank-you, total, payment method & deadline, Complete payment.
    Stage 2 (dibayar)  : payment received, preparation estimate, View order.
    Stage 3 (dikirim/selesai): courier & tracking number, Track order.
--}}
@component('mail::message')
Hello **{{ $nama }}**,

{!! $pesanUtamaHtml ?? '' !!}

@if (filled($catatan))
@component('mail::panel')
{{ $catatan }}
@endcomponent
@endif

@component('mail::table')
| Item | Qty | Subtotal |
|:-----|----:|---------:|
@foreach ($pesanan->items as $item)
| {{ $item->product_name }}@if ($item->variant_name) · {{ $item->variant_name }}@endif | {{ $item->quantity }} | {{ dolar($item->subtotal) }} |
@endforeach
@endcomponent

**Total: {{ dolar($pesanan->grand_total) }}**

@if ($kejadian === 'dibuat' && $rekening)
@component('mail::panel')
**Transfer to {{ $rekening['bank'] }} {{ $rekening['nomor'] }}**
<br>
a.n. {{ $rekening['atas_nama'] }}
<br>
After transferring, upload the receipt from your order page.
@endcomponent
@endif

@if (in_array($kejadian, ['dikirim', 'selesai'], true))
@component('mail::panel')
**Shipping details**

Courier: {{ $pengiriman['kurir'] !== '' ? $pengiriman['kurir'] : '—' }}@if ($pengiriman['layanan'] !== '') ({{ $pengiriman['layanan'] }})@endif<br>
Tracking number: **{{ $pengiriman['resi'] !== '' ? $pengiriman['resi'] : 'Will be updated soon' }}**
@endcomponent
@endif

@component('mail::panel')
**Ship to**

{!! nl2br(e($alamat)) !!}
@endcomponent

@if ($kejadian === 'dibuat')
@component('mail::button', ['url' => $urlBayar])
Complete payment
@endcomponent
@if ($urlBayar !== $urlPesanan)
<br>
<a href="{{ $urlPesanan }}" style="color: #b91c1c; text-decoration: underline;">View order</a>
@endif
@elseif (in_array($kejadian, ['dikirim', 'selesai'], true))
@component('mail::button', ['url' => $urlLacak])
Track order
@endcomponent
<a href="{{ $urlPesanan }}" style="color: #b91c1c; text-decoration: underline;">View order details</a>
@else
@component('mail::button', ['url' => $urlPesanan])
View order
@endcomponent
@endif

{!! $footerKustomHtml ?? '' !!}
@endcomponent
