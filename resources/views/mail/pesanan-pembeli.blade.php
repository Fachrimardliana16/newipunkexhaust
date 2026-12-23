{{--
    Email to the buyer — one template for every order stage.

    Stage 1 (dibuat)   : thank-you, total, payment method & deadline, Complete payment.
    Stage 2 (dibayar)  : payment received, preparation estimate, View order.
    Stage 3 (dikirim/selesai): courier & tracking number, Track order.
--}}
@component('mail::message')
Hello **{{ $nama }}**,

@if ($kejadian === 'dibuat')
Thank you for your order **{{ $pesanan->order_number }}**. We have received it and it is awaiting payment.

**Order total: {{ dolar($pesanan->grand_total) }}**
Payment method: **{{ $pesanan->payment_method?->value === 'paypal' ? 'PayPal' : 'Bank transfer' }}**

@if ($pesanan->expires_at)
Please complete payment before **{{ $pesanan->expires_at->format('d M Y, H:i T') }}**. Orders not paid by then are cancelled automatically.
@endif

@if ($pesanan->payment_method?->value === 'paypal')
You can complete your payment securely through PayPal using the button below.
@elseif ($rekening)
Transfer the order total to the account below, then upload your payment receipt from the order page.
@else
Complete the payment using the instructions on your order page.
@endif

@elseif ($kejadian === 'dibayar')
Thank you — we have received your payment for order **{{ $pesanan->order_number }}**.

Our team is preparing your order now. Production and preparation usually take **{{ $estimasiProses }}** before it is handed to the courier. We will send you another email with the courier and tracking number as soon as it ships.

@elseif ($kejadian === 'dikirim')
Order **{{ $pesanan->order_number }}** has been shipped and is on its way to you.

@elseif ($kejadian === 'selesai')
Order **{{ $pesanan->order_number }}** is complete. Thank you for shopping with us.

@elseif ($kejadian === 'dibatalkan')
Order **{{ $pesanan->order_number }}** has been cancelled.

@elseif ($kejadian === 'ongkir')
The international shipping cost for order **{{ $pesanan->order_number }}** has been set. The total is now **{{ dolar($pesanan->grand_total) }}**, and you can continue payment from your order page.

@elseif ($kejadian === 'bukti_ditolak')
We could not verify the payment proof for order **{{ $pesanan->order_number }}**. Please upload a clearer copy from your order page.

@else
Thank you for your order **{{ $pesanan->order_number }}**.

@endif

@if (filled($pesanKustom ?? null))
@component('mail::panel')
{!! nl2br(e($pesanKustom)) !!}
@endcomponent
@endif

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

Need help? Contact us at @if ($emailToko !== '')<a href="mailto:{{ $emailToko }}" style="color: #b91c1c; text-decoration: underline;">{{ $emailToko }}</a>@if ($teleponToko !== '') or {{ $teleponToko }}@endif @elseif ($teleponToko !== ''){{ $teleponToko }} @else <a href="{{ $urlKontak }}" style="color: #b91c1c; text-decoration: underline;">our contact page</a> @endif.

@if (filled($footerKustom ?? null))
{!! nl2br(e($footerKustom)) !!}

@endif
Regards,
{{ $toko->teks('site_name', 'Ipunk Exhaust') }}
@endcomponent
