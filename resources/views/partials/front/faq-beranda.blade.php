@php
    /** @var \Illuminate\Support\Collection $faq */
    $faq = $faq ?? collect();
@endphp

@if ($faq->isNotEmpty())
    @php
        $perKelompok = $faq->groupBy('group_key');
        $tampil = (int) config('iksan.home.faq_visible', 4);
        $adaSisa = $faq->count() > $tampil;
    @endphp

    <section id="faq" class="bg-white py-12 lg:py-24" x-data="{ terbuka: false }">
        <div class="container-page">
            <div class="grid gap-8 lg:grid-cols-[0.7fr_1.3fr] lg:gap-16">

                <div class="lg:sticky lg:top-24 lg:self-start">
                    <p class="part-no">07 / {{ __('site.home.faq_eyebrow') }}</p>
                    <h2 class="mt-3 text-3xl tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                        {{ __('site.home.faq_title') }}
                    </h2>
                    <p class="mt-3 max-w-md text-base leading-relaxed text-slate-600">
                        {{ __('site.home.faq_subtitle') }}
                    </p>
                    <p class="tech mt-2 text-xs text-slate-500">
                        {{ __('site.home.faq_count', ['count' => $faq->count()]) }}
                    </p>

                    <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-50 p-5">
                        <p class="text-sm font-bold text-slate-900">{{ __('site.home.cta_title') }}</p>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600">{{ __('site.home.cta_body') }}</p>
                        <a href="{{ route('front.contact') }}" wire:navigate
                           class="mt-3 inline-flex min-h-[44px] items-center text-sm font-semibold text-accent underline-offset-4 hover:underline">
                            {{ __('site.nav.contact') }}
                        </a>
                    </div>
                </div>

                <div>
                    @php $nomor = 0; @endphp

                    @foreach ($perKelompok as $butir)
                        @php $grupTersembunyi = $nomor >= $tampil; @endphp

                        <div class="{{ $loop->first ? '' : 'mt-8' }} faq-sisa"
                             @if ($grupTersembunyi) x-show="terbuka" x-cloak @endif>
                            <h3 class="part-no mb-1">{{ $butir->first()->labelKelompok() }}</h3>

                            <div class="border-t border-slate-200">
                                @foreach ($butir as $item)
                                    @php
                                        $sisa = $nomor >= $tampil;
                                        $nomor++;
                                    @endphp

                                    <div class="faq-sisa" @if ($sisa) x-show="terbuka" x-cloak @endif>
                                        <details class="faq-item">
                                            <summary>
                                                <span class="text-base font-semibold">{{ $item->pertanyaan() }}</span>
                                                <x-ikon name="chevron-down" :size="18"
                                                        class="flex-none text-slate-400 transition-transform duration-200" />
                                            </summary>
                                            <div class="pb-4 pr-8 text-sm leading-relaxed text-slate-600">
                                                {!! nl2br(e($item->jawaban())) !!}
                                            </div>
                                        </details>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    @if ($adaSisa)
                        <div class="mt-6">
                            <button type="button"
                                    class="btn btn-outline"
                                    data-faq-toggle
                                    x-on:click="terbuka = !terbuka"
                                    :aria-expanded="terbuka ? 'true' : 'false'">
                                <span x-show="!terbuka">{{ __('site.home.faq_more') }}</span>
                                <span x-show="terbuka" x-cloak>{{ __('site.home.faq_less') }}</span>
                                <x-ikon name="chevron-down" :size="16"
                                        class="flex-none transition-transform duration-200"
                                        ::class="terbuka && 'rotate-180'" />
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endif
