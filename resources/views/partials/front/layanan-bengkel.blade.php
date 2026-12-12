@php
    /** @var \App\Support\Pengaturan $toko */
    $layanan = collect(range(1, 3))
        ->map(fn (int $i): array => [
            'nomor' => str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            'judul' => (string) ($toko->teks('layanan_'.$i.'_judul') ?: __('site.home.layanan_'.$i)),
            'isi' => (string) ($toko->teks('layanan_'.$i.'_isi') ?: __('site.home.layanan_'.$i.'_isi')),
        ])
        ->filter(fn (array $l): bool => filled($l['judul']) || filled($l['isi']))
        ->values();

    $judulSection = $toko->teks('layanan_judul') ?: __('site.home.layanan_judul');
@endphp

@if ($layanan->isNotEmpty())
    <section id="layanan" class="border-b border-slate-200 bg-slate-50 py-12 lg:py-24">
        <div class="container-page">
            <div class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr] lg:gap-16">

                <div class="lg:sticky lg:top-24 lg:self-start">
                    <p class="part-no">05 / {{ __('site.home.services_eyebrow') }}</p>
                    <h2 class="mt-3 text-3xl tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                        {{ $judulSection }}
                    </h2>
                    <p class="mt-3 max-w-md text-base leading-relaxed text-slate-600">
                        {{ __('site.home.services_sub') }}
                    </p>
                </div>

                <div>
                    @foreach ($layanan as $i => $item)
                        <article class="grid grid-cols-[auto_1fr] gap-4 border-t py-5 sm:gap-5 sm:py-6 {{ $i === 0 ? 'border-accent' : 'border-slate-300' }}">
                            <span class="text-4xl font-extrabold tabular-nums {{ $i === 0 ? 'text-accent' : 'text-slate-500' }}">
                                {{ $item['nomor'] }}
                            </span>

                            <div>
                                @if ($item['judul'] !== '')
                                    <h3 class="text-lg font-extrabold tracking-tight text-slate-900">
                                        {{ $item['judul'] }}
                                    </h3>
                                @endif

                                @if ($item['isi'] !== '')
                                    <p class="mt-1 max-w-xl text-sm leading-relaxed text-slate-600">
                                        {{ $item['isi'] }}
                                    </p>
                                @endif
                            </div>
                        </article>
                    @endforeach

                    <div class="border-t border-slate-300"></div>
                </div>
            </div>
        </div>
    </section>
@endif
