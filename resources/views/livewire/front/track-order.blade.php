<div x-data
     x-init="if (window.iksanRecaptchaToken) $wire.recaptchaToken = window.iksanRecaptchaToken"
     x-on:recaptcha-token.window="$wire.recaptchaToken = $event.detail?.token ?? ''"
     x-on:recaptcha-gagal.window="window.iksanRecaptchaReset && window.iksanRecaptchaReset()">
    <div class="border-b border-slate-200 bg-slate-50">
        <div class="container-page py-10 sm:py-14 lg:py-20">
            <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_27rem] lg:items-center lg:gap-16">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="merek-pita h-4 w-1.5" aria-hidden="true"></span>
                        <p class="part-no">01 / {{ __('site.order.track') }}</p>
                    </div>
                    <h1 class="mt-4 text-4xl leading-[1.05] tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                        {{ __('site.order.track') }}
                    </h1>
                    <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                        {{ __('site.order.track_hint') }}
                    </p>
                </div>

                <form wire:submit="lacak" class="relative border-t-4 border-slate-900 bg-white p-5 shadow-[0_18px_50px_-44px_rgb(15_23_42/0.6)] sm:p-6">
                    <div class="livery-garis absolute inset-x-0 top-0 h-1" aria-hidden="true"></div>
                    <p class="part-no">02 / {{ __('site.order.track') }}</p>

                    <div class="mt-4 space-y-4">
                        <div>
                            <label class="label" for="nomor">{{ __('site.order.number') }}</label>
                            <input id="nomor" type="text" class="field uppercase" wire:model="nomor" required aria-required="true"
                                   placeholder="IK-20261017-XXXXXX">
                            @error('nomor') <p class="field-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="label" for="email">{{ __('site.checkout.email') }}</label>
                            <input id="email" type="email" class="field" wire:model="email" required aria-required="true">
                            @error('email') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @if ($recaptchaAktif)
                        <div class="mt-4" wire:ignore>
                            <div data-recaptcha-wrap class="hidden">
                                <div class="inline-block rounded-lg bg-white p-1">
                                    <div id="recaptcha-track"
                                         data-recaptcha
                                         data-sitekey="{{ $recaptchaSiteKey }}"
                                         data-lang="{{ app()->getLocale() }}"></div>
                                </div>
                            </div>
                            <p class="mt-1.5 text-xs text-dim">
                                This site is protected by reCAPTCHA and the Google
                                <a href="https://policies.google.com/privacy" target="_blank" rel="noopener" class="underline">Privacy Policy</a> and
                                <a href="https://policies.google.com/terms" target="_blank" rel="noopener" class="underline">Terms of Service</a> apply.
                            </p>
                        </div>
                    @endif

                    <button type="submit" class="btn btn-primary mt-5 w-full" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="lacak">{{ __('site.order.track_submit') }}</span>
                        <span wire:loading wire:target="lacak">{{ __('site.common.loading') }}</span>
                    </button>

                    @if ($galat)
                        <p class="field-error mt-3" role="alert" tabindex="-1" data-galat-utama
                           x-data
                           x-init="$nextTick(() => { $el.scrollIntoView({ block: 'center', behavior: 'smooth' }); $el.focus({ preventScroll: true }); })">{{ $galat }}</p>
                    @endif
                </form>
            </div>
        </div>
    </div>

    @foreach ($hasil as $data)
        <section class="bg-white" aria-labelledby="nomor-pesanan-{{ $loop->index }}">
            <div class="container-page py-10 lg:py-16">
                <div class="border-t-4 border-slate-900 bg-white shadow-[0_18px_50px_-46px_rgb(15_23_42/0.6)]">

                    <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-7">
                        <div>
                            <p class="part-no">{{ __('site.order.number') }}</p>
                            <h2 id="nomor-pesanan-{{ $loop->index }}" class="tech mt-1 text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">
                                {{ $data['nomor'] }}
                            </h2>
                        </div>
                        <x-lencana :nada="$data['status']->nada()" :teks="$data['status']->label()" />
                    </div>

                    <div class="livery-garis h-1 w-full" aria-hidden="true"></div>

                    <div class="grid gap-0 lg:grid-cols-[minmax(0,1fr)_21rem]">
                        <div class="p-5 sm:p-7">
                            <dl class="grid grid-cols-2 gap-5 sm:grid-cols-4">
                                <div>
                                    <dt class="part-no">{{ __('site.cart.total') }}</dt>
                                    <dd class="tech mt-1 text-lg font-semibold text-slate-900">{{ dolar($data['total']) }}</dd>
                                </div>
                                <div>
                                    <dt class="part-no">{{ __('site.order.item') }}</dt>
                                    <dd class="tech mt-1 text-lg font-semibold text-slate-900">{{ $data['item'] }}</dd>
                                </div>
                                <div>
                                    <dt class="part-no">{{ __('site.checkout.courier') }}</dt>
                                    <dd class="tech mt-1 text-lg font-semibold text-slate-900">{{ $data['kurir'] ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="part-no">{{ __('site.order.tracking_number') }}</dt>
                                    <dd class="tech mt-1 break-all text-lg font-semibold text-slate-900">{{ $data['resi'] ?? '—' }}</dd>
                                </div>
                            </dl>

                            <div class="measure-line my-6"></div>

                            <a href="{{ $data['url'] }}" class="btn btn-outline">
                                {{ __('site.order.print_invoice') }}
                            </a>
                        </div>

                        @if (count($data['riwayat']) > 0)
                            <div class="border-t border-slate-200 bg-slate-50 p-5 sm:p-7 lg:border-l lg:border-t-0">
                                <p class="part-no">{{ __('site.order.history') }}</p>

                                <ol class="relative mt-4 space-y-5 border-l border-slate-300 pl-5">
                                    @foreach ($data['riwayat'] as $riwayat)
                                        <li class="relative text-sm">
                                            <span class="absolute -left-[1.55rem] top-1.5 h-2 w-2 rounded-full bg-accent ring-4 ring-slate-50" aria-hidden="true"></span>
                                            <span class="tech block text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400">
                                                {{ $riwayat->created_at?->format('M j, Y H:i') }}
                                            </span>
                                            <span class="mt-1 block font-semibold text-slate-900">{{ $riwayat->to_status->label() }}</span>
                                            @if ($riwayat->note)
                                                <span class="mt-0.5 block text-slate-600">{{ $riwayat->note }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endforeach
</div>
