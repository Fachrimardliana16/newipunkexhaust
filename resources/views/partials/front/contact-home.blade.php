@php
    /** @var \App\Support\Pengaturan $toko */
    $judul = $toko->teks('cta_judul') ?: __('site.home.visit_title');
    $isi = $toko->teks('cta_isi') ?: __('site.home.visit_sub');

    $alamat = $toko->teks('address_full');
    $jam = $toko->teks('operational_hours');
    $wa = preg_replace('/\D/', '', (string) $toko->teks('whatsapp_number'));
    $email = $toko->teks('contact_email');
    $sosial = $toko->mediaSosial();

    $info = collect([
        $alamat !== '' ? ['ikon' => 'map', 'label' => __('site.contact.address'), 'nilai' => $alamat] : null,
        $jam !== '' ? ['ikon' => 'clock', 'label' => __('site.contact.hours'), 'nilai' => $jam] : null,
    ])->filter();

    $aksi = collect([
        $wa !== '' ? ['jenis' => 'wa', 'url' => 'https://wa.me/'.$wa, 'ikon' => 'whatsapp', 'label' => __('site.home.cta_primary')] : null,
        $email !== '' ? ['jenis' => 'mail', 'url' => 'mailto:'.$email, 'ikon' => 'mail', 'label' => __('site.contact.email')] : null,
    ])->filter();
@endphp

<section id="hubungi" class="border-b border-slate-200 bg-white py-12 lg:py-24">
    <div class="container-page">
        <div class="overflow-hidden rounded-[20px] border border-slate-200 bg-slate-50">
            <div class="grid lg:grid-cols-[1.15fr_0.85fr]">

                <div class="p-5 sm:p-10 lg:p-12">
                    <p class="part-no">06 / {{ __('site.nav.contact') }}</p>
                    <h2 class="mt-3 max-w-xl text-3xl tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                        {{ $judul }}
                    </h2>
                    <p class="mt-3 max-w-xl text-base leading-relaxed text-slate-600">
                        {{ $isi }}
                    </p>

                    @if ($info->isNotEmpty())
                        <dl class="mt-6 grid gap-3 sm:grid-cols-2">
                            @foreach ($info as $item)
                                <div class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-4">
                                    <x-ikon :name="$item['ikon']" :size="18" class="mt-0.5 flex-none text-accent" />
                                    <div class="min-w-0">
                                        <dt class="text-[11px] font-bold uppercase tracking-[0.12em] text-slate-500">{{ $item['label'] }}</dt>
                                        <dd class="mt-1 break-words text-sm font-semibold text-slate-800">{{ $item['nilai'] }}</dd>
                                    </div>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </div>

                <div class="border-t border-slate-200 bg-white p-5 sm:p-10 lg:border-l lg:border-t-0 lg:p-12">
                    <p class="part-no">Direct line</p>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">
                        {{ __('site.whatsapp.panel_body') }}
                    </p>

                    <div class="mt-5 space-y-2">
                        @foreach ($aksi as $item)
                            <a href="{{ $item['url'] }}"
                               @if ($item['jenis'] !== 'tel' && $item['jenis'] !== 'mail') target="_blank" rel="noopener noreferrer" @endif
                               class="aksi-kontak w-full justify-start {{ $item['jenis'] === 'wa' ? 'aksi-kontak--wa' : '' }}">
                                <x-ikon :name="$item['ikon']" :size="18" />
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>

                    @if ($sosial->isNotEmpty())
                        <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-200 pt-5">
                            @foreach ($sosial as $item)
                                <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer"
                                   class="btn-icon border border-slate-200 bg-white"
                                   title="{{ ucfirst($item['platform']) }}">
                                    <x-ikon :name="$item['platform']" />
                                    <span class="visually-hidden">{{ ucfirst($item['platform']) }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <p class="mt-8 border-t border-slate-200 pt-4 text-xs leading-relaxed text-slate-500">
                        {{ __('site.contact.subtitle') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>
