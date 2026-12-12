@php
    /** @var \App\Support\Pengaturan $toko */
    $langkah = collect(range(1, 4))
        ->map(fn (int $i): string => (string) ($toko->teks('cara_pesan_langkah_'.$i) ?: __('site.home.langkah_'.$i)))
        ->filter(fn (string $isi): bool => filled($isi))
        ->values();

    $judul = $toko->teks('cara_pesan_judul') ?: __('site.home.langkah_judul');
@endphp

@if ($langkah->isNotEmpty())
    <section id="proses" class="border-b border-slate-200 bg-white py-12 lg:py-24">
        <div class="container-page">
            <div class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16">

                <div class="lg:sticky lg:top-24 lg:self-start">
                    <p class="part-no">04 / {{ __('site.home.process_eyebrow') }}</p>
                    <h2 class="mt-3 text-3xl tracking-tight text-slate-900 sm:text-4xl">
                        {{ $judul }}
                    </h2>
                    <p class="mt-3 max-w-md text-base leading-relaxed text-slate-600">
                        {{ __('site.home.cta_body') }}
                    </p>

                    <a href="{{ route('front.track') }}" wire:navigate
                       class="mt-5 inline-flex min-h-[44px] items-center text-sm font-semibold text-accent underline-offset-4 hover:underline">
                        {{ __('site.order.track') }}
                    </a>
                </div>

                <ol class="space-y-3">
                    @foreach ($langkah as $i => $isi)
                        <li class="flex items-start gap-4 rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                            <span class="step-nomor" aria-hidden="true">{{ $i + 1 }}</span>
                            <p class="pt-1.5 text-sm leading-relaxed text-slate-700 sm:text-base">
                                {{ $isi }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>
@endif
