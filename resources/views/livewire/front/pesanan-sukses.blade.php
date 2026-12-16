<div>
    @php
        $menungguOngkir = $order->shipping_is_intl && $order->shipping_quoted_at === null;
    @endphp

    <div class="container-page py-8 lg:py-16">
        <div class="mx-auto max-w-2xl">

            <p class="part-no">01 / {{ __('site.order.success_title') }}</p>

            <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">{{ __('site.order.success_title') }}</h1>
            <p class="mt-3 text-slate-600">{{ __('site.order.success_body') }}</p>

            <div class="plate mt-8 p-5 lg:p-6">
                <p class="part-no">{{ __('site.order.number') }}</p>
                <p class="tech mt-1 text-2xl font-bold">{{ $order->order_number }}</p>

                <div class="measure-line my-5"></div>

                <dl class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="part-no">{{ __('site.order.status') }}</dt>
                        <dd class="mt-1">
                            <x-lencana :nada="$order->status->nada()" :teks="$order->status->label()" />
                        </dd>
                    </div>
                    <div>
                        <dt class="part-no">{{ $menungguOngkir ? __('site.checkout.total_before_shipping') : __('site.cart.total') }}</dt>
                        <dd class="tech mt-1 text-lg">{{ dolar($order->grand_total) }}</dd>
                    </div>
                </dl>
            </div>

            @if ($menungguOngkir)
                <div class="plate mt-6 border-l-2 border-l-warn p-5 lg:p-6">
                    <p class="part-no">{{ __('site.order.shipping_quote_pending_title') }}</p>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        {{ __('site.order.shipping_quote_pending_body') }}
                    </p>
                </div>
            @endif

            @if (filled($order->tracking_number) || filled($order->shipping_courier))
                <div class="plate mt-6 p-5 lg:p-6">
                    <p class="part-no">{{ __('site.order.track') }}</p>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-3">
                        <div>
                            <dt class="part-no">{{ __('site.checkout.courier') }}</dt>
                            <dd class="mt-1 font-medium">{{ $order->shipping_courier ?: '—' }}@if (filled($order->shipping_service)) · {{ $order->shipping_service }}@endif</dd>
                        </div>
                        <div>
                            <dt class="part-no">{{ __('site.order.tracking_number') }}</dt>
                            <dd class="tech mt-1 break-all font-semibold">{{ $order->tracking_number ?: '—' }}</dd>
                        </div>
                    </dl>
                    <a href="{{ route('front.track', ['kode' => $order->order_number]) }}" class="btn btn-outline mt-4">
                        {{ __('site.order.track_submit') }}
                    </a>
                </div>
            @endif

            {{-- ═══ PAYPAL: pesanan belum dibayar ═══════════════════════════
                 Muncul kalau pembeli memilih PayPal tetapi pesanan PayPal-nya
                 gagal dibuat (PayPal sedang tidak dapat dihubungi), atau ia
                 menutup jendela PayPal tanpa menyelesaikan pembayaran.

                 Tanpa blok ini, pembeli buntu: pesanan sudah ada, stok sudah
                 ditahan, dan tidak ada satu pun tombol untuk membayar. --}}
            @if ($order->status->value === 'cancelled')
                <div class="plate mt-6 p-5 lg:p-6">
                    <p class="part-no">{{ __('site.order.status') }}</p>
                    <p class="mt-3 text-sm text-slate-600">
                        {{ __('site.order.cancelled_body') }}
                    </p>
                </div>
            @endif

            @if (! $menungguOngkir && $order->status->value === 'pending' && $order->payment_method?->value === 'paypal' && $order->payment_status->value === 'unpaid')
                <div class="plate mt-6 p-5 lg:p-6">
                    <p class="part-no">02 / PayPal</p>

                    <p class="mt-3 text-sm text-slate-600">
                        {{ __('site.order.paypal_unpaid_body') }}
                    </p>

                    <p class="mt-2 text-sm">
                        {{ __('site.cart.total') }}:
                        <span class="tech font-bold text-ink">{{ dolar($order->grand_total) }}</span>
                    </p>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('front.paypal.start', $order) }}" class="btn btn-primary">
                            {{ __('site.order.paypal_pay') }}
                        </a>
                    </div>

                    <p class="mt-3 text-xs text-dim">
                        {{ __('site.order.paypal_delay') }}
                    </p>
                </div>
            @endif

            @if (! $menungguOngkir && $order->status->value === 'pending' && $order->payment_method?->value === 'manual' && $order->payment_status->value === 'unpaid' && count($rekening) > 0)
                <div class="plate mt-6 p-5 lg:p-6">
                    <p class="part-no">02 / {{ __('site.order.manual_instructions') }}</p>

                    <p class="mt-3 text-sm text-slate-600">
                        {{ __('site.order.manual_transfer_body') }}
                    </p>

                    <p class="mt-2 text-sm">
                        {{ __('site.cart.total') }}:
                        <span class="tech font-bold text-ink">{{ dolar($order->grand_total) }}</span>
                    </p>

                    <ul class="mt-4 space-y-3">
                        @foreach ($rekening as $bank)
                            <li class="flex flex-wrap items-center gap-3">
                                <span class="badge badge-steel">{{ $bank['bank'] ?? '-' }}</span>
                                <span class="tech text-lg">{{ $bank['nomor'] ?? '-' }}</span>
                                <span class="text-sm text-slate-600">
                                    {{ __('site.order.account_holder') }}: {{ $bank['atas_nama'] ?? '-' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>

                    <a href="{{ route('front.payment.upload', ['ulid' => $order->ulid]) }}"
                       class="btn btn-primary mt-5">
                        {{ __('site.proof.upload_title') }}
                    </a>
                </div>
            @endif

            <div class="plate mt-6 p-5 lg:p-6">
                <p class="part-no">03 / {{ __('site.checkout.summary') }}</p>

                <ul class="mt-4 divide-y divide-line-soft">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-4 py-3 text-sm">
                            <span>
                                {{ $item->product_name }}
                                @if ($item->variant_name)
                                    <span class="text-muted">· {{ $item->variant_name }}</span>
                                @endif
                                <span class="tech block text-xs text-dim">{{ $item->quantity }} × {{ dolar($item->unit_price) }}</span>
                            </span>
                            <span class="tech flex-none">{{ dolar($item->subtotal) }}</span>
                        </li>
                    @endforeach
                </ul>

                <div class="measure-line my-4"></div>

                <div class="space-y-1 text-sm">
                    <div class="flex justify-between">
                        <span class="text-muted">{{ __('site.cart.subtotal') }}</span>
                        <span class="tech">{{ dolar($order->subtotal) }}</span>
                    </div>
                    @if ((float) $order->discount_amount > 0)
                        <div class="flex justify-between text-ok">
                            <span>{{ __('site.cart.discount') }}</span>
                            <span class="tech">-{{ dolar($order->discount_amount) }}</span>
                        </div>
                    @endif
                    @if ((float) $order->shipping_cost > 0)
                        <div class="flex justify-between">
                            <span class="text-muted">{{ __('site.cart.shipping') }}</span>
                            <span class="tech">{{ dolar($order->shipping_cost) }}</span>
                        </div>
                    @endif
                </div>

                <div class="measure-line my-4"></div>

                <div class="flex items-baseline justify-between">
                    <span class="font-semibold">{{ __('site.cart.total') }}</span>
                    <span class="tech text-2xl font-bold text-accent">{{ dolar($order->grand_total) }}</span>
                </div>
            </div>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('front.products.index') }}" class="btn btn-primary" wire:navigate>
                    {{ __('site.cart.continue_shopping') }}
                </a>
                <a href="{{ route('front.track') }}" class="btn btn-outline">{{ __('site.order.track') }}</a>
            </div>
        </div>
    </div>
</div>
