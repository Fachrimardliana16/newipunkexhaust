<div x-data
     x-init="if (window.iksanRecaptchaToken) $wire.recaptchaToken = window.iksanRecaptchaToken"
     x-on:recaptcha-token.window="$wire.recaptchaToken = $event.detail?.token ?? ''"
     x-on:recaptcha-gagal.window="window.iksanRecaptchaReset && window.iksanRecaptchaReset()">
    @php
        /** @var \App\Support\Pengaturan $toko */
        $wa = preg_replace('/\D/', '', (string) $toko->teks('whatsapp_number'));
        $telepon = preg_replace('/\D/', '', (string) $toko->teks('phone_number')) ?: $wa;
        $email = $toko->teks('contact_email');
        $jam = $toko->teks('operational_hours');
        $alamat = $toko->teks('address_full');
        $lat = $toko->teks('maps_lat');
        $lng = $toko->teks('maps_lng');
    @endphp

    {{-- Kepala: judul besar, lalu kanal langsung di sisi kanan. --}}
    <section class="border-b border-slate-200 bg-slate-50">
        <div class="container-page py-10 sm:py-14 lg:py-20">
            <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-end lg:gap-16">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="merek-pita h-4 w-1.5" aria-hidden="true"></span>
                        <p class="part-no">01 / {{ __('site.contact.title') }}</p>
                    </div>
                    <h1 class="mt-4 text-4xl leading-[1.05] tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                        {{ __('site.contact.title') }}
                    </h1>
                    <p class="mt-5 max-w-2xl text-base leading-relaxed text-slate-600 sm:text-lg">
                        {{ __('site.contact.subtitle') }}
                    </p>
                </div>

                @if ($wa !== '')
                    <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener noreferrer"
                       class="group flex min-h-[76px] items-center justify-between gap-4 rounded-xl bg-[#0B7A5C] px-5 py-4 text-white transition hover:bg-[#096B51]">
                        <span>
                            <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-white/65">
                                {{ __('site.contact.call') }}
                            </span>
                            <span class="tech mt-1 block text-lg font-semibold">+{{ $wa }}</span>
                        </span>
                        <x-ikon name="whatsapp" :size="26" class="flex-none transition-transform group-hover:scale-110" />
                    </a>
                @endif
            </div>
        </div>
    </section>

    <section class="bg-white">
        <div class="container-page py-10 lg:py-16">
            <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start lg:gap-12">

                {{-- Kolom formulir. --}}
                <div>
                    @if ($terkirim)
                        <div class="border-t-4 border-ok bg-white p-6 shadow-[0_18px_50px_-44px_rgb(15_23_42/0.6)] sm:p-8">
                            <p class="part-no text-ok">02 / {{ __('site.contact.send') }}</p>
                            <p class="mt-4 text-xl font-extrabold tracking-tight text-slate-900">{{ __('site.contact.sent') }}</p>
                            <button type="button" class="btn btn-outline mt-6" wire:click="$set('terkirim', false)">
                                {{ __('site.contact.send_another') }}
                            </button>
                        </div>
                    @else
                        <div class="border-t-4 border-slate-900 bg-white p-5 shadow-[0_18px_50px_-44px_rgb(15_23_42/0.6)] sm:p-8">
                            <div class="flex flex-wrap items-end justify-between gap-2">
                                <div>
                                    <p class="part-no">02 / {{ __('site.contact.send') }}</p>
                                    <h2 class="mt-2 text-2xl tracking-tight text-slate-900">{{ __('site.contact.send') }}</h2>
                                </div>
                                @if ($jam !== '')
                                    <span class="tech text-[10px] font-semibold uppercase tracking-[0.14em] text-slate-400">
                                        {{ $jam }}
                                    </span>
                                @endif
                            </div>

                            <div class="measure-line my-5"></div>

                            <form wire:submit="kirim">
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="label" for="nama">{{ __('site.contact.name') }}</label>
                                        <input id="nama" type="text" class="field" wire:model="nama" required aria-required="true" autocomplete="name">
                                        @error('nama') <p class="field-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="label" for="email">{{ __('site.contact.email') }}</label>
                                        <input id="email" type="email" class="field" wire:model="email" required aria-required="true" autocomplete="email">
                                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="label" for="telepon">{{ __('site.contact.phone') }}</label>
                                        <input id="telepon" type="tel" class="field" wire:model="telepon" autocomplete="tel">
                                        @error('telepon') <p class="field-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="label" for="subjek">{{ __('site.contact.subject') }}</label>
                                        <input id="subjek" type="text" class="field" wire:model="subjek">
                                        @error('subjek') <p class="field-error">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="label" for="pesan">{{ __('site.contact.message') }}</label>
                                        <textarea id="pesan" class="field" rows="7" wire:model="pesan" required aria-required="true"></textarea>
                                        @error('pesan') <p class="field-error">{{ $message }}</p> @enderror
                                    </div>
                                </div>

                                <div class="visually-hidden" aria-hidden="true">
                                    <label for="perusahaan">Company</label>
                                    <input id="perusahaan" type="text" wire:model="perusahaan" tabindex="-1" autocomplete="off">
                                </div>

                                @if ($recaptchaAktif)
                                    <div class="mt-4" wire:ignore x-data x-init="window.iksanRecaptchaPasang && window.iksanRecaptchaPasang()">
                                        <div data-recaptcha-wrap class="hidden">
                                            <div class="inline-block rounded-lg bg-white p-1">
                                                <div id="recaptcha-contact"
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

                                <div class="mt-6 flex flex-wrap items-center gap-4">
                                    <button type="submit" class="btn btn-primary min-w-[12rem]" wire:loading.attr="disabled">
                                        <span wire:loading.remove wire:target="kirim">{{ __('site.contact.send') }}</span>
                                        <span wire:loading wire:target="kirim">{{ __('site.common.loading') }}</span>
                                    </button>
                                    @if ($jam !== '')
                                        <p class="text-xs leading-relaxed text-slate-500">{{ $jam }}</p>
                                    @endif
                                </div>

                                @if ($galat)
                                    <p class="field-error mt-4" role="alert" tabindex="-1" data-galat-utama
                                       x-data
                                       x-init="$nextTick(() => { $el.scrollIntoView({ block: 'center', behavior: 'smooth' }); $el.focus({ preventScroll: true }); })">{{ $galat }}</p>
                                @endif
                            </form>
                        </div>
                    @endif
                </div>

                {{-- Rel informasi: satu daftar, bukan tiga kartu kecil. --}}
                <aside class="space-y-5 lg:sticky lg:top-28">
                    <div class="border-t-2 border-slate-900 bg-slate-50 p-5">
                        <p class="part-no">{{ __('site.contact.call') }}</p>

                        <dl class="mt-4 space-y-4 text-sm">
                            @if ($email !== '')
                                <div>
                                    <dt class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">{{ __('site.contact.email') }}</dt>
                                    <dd class="mt-1">
                                        <!--email_off--><a href="mailto:{{ $email }}" class="break-all font-semibold text-slate-700 hover:text-accent-hover">{{ $email }}</a><!--/email_off-->
                                    </dd>
                                </div>
                            @endif

                            @if ($telepon !== '' && $telepon !== $wa)
                                <div>
                                    <dt class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">{{ __('site.contact.phone') }}</dt>
                                    <dd class="tech mt-1 font-semibold text-slate-700">{{ $telepon }}</dd>
                                </div>
                            @endif

                            @if ($jam !== '')
                                <div>
                                    <dt class="text-[10px] font-bold uppercase tracking-[0.14em] text-slate-400">{{ __('site.contact.hours') }}</dt>
                                    <dd class="mt-1 flex items-start gap-2 text-slate-600">
                                        <x-ikon name="clock" :size="15" class="mt-0.5 flex-none" />
                                        <span>{{ $jam }}</span>
                                    </dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    @if ($alamat !== '')
                        <div class="border-t-2 border-slate-900 bg-white p-5 shadow-[0_18px_50px_-50px_rgb(15_23_42/0.5)]">
                            <p class="part-no">{{ __('site.contact.address') }}</p>
                            <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $alamat }}</p>

                            @if ($lat !== '' && $lng !== '')
                                <a href="https://www.google.com/maps/search/?api=1&query={{ $lat }},{{ $lng }}"
                                   target="_blank" rel="noopener noreferrer" class="btn btn-outline mt-4 w-full">
                                    <x-ikon name="map" :size="16" />
                                    {{ __('site.contact.open_maps') }}
                                </a>
                            @endif
                        </div>
                    @endif
                </aside>
            </div>
        </div>
    </section>
</div>
