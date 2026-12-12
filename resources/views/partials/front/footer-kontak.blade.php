<ul class="mt-3 space-y-2 text-sm">
    @if ($waFooter = $toko->teks('whatsapp_number'))
        <li class="flex items-center gap-2">
            <x-ikon name="whatsapp" :size="16" class="flex-none" />
            <a href="https://wa.me/{{ preg_replace('/\D/', '', $waFooter) }}"
               target="_blank" rel="noopener noreferrer"
               class="footer-tautan tech inline-flex min-h-[44px] items-center">
                +{{ preg_replace('/\D/', '', $waFooter) }}
            </a>
        </li>
    @endif

    @if ($emailFooter = $toko->teks('contact_email'))
        <li class="flex items-center gap-2">
            <x-ikon name="mail" :size="16" class="flex-none" />
            <!--email_off--><a href="mailto:{{ $emailFooter }}" class="footer-tautan inline-flex min-h-[44px] items-center truncate">{{ $emailFooter }}</a><!--/email_off-->
        </li>
    @endif

    @if ($jamFooter = $toko->teks('operational_hours'))
        <li class="flex items-start gap-2">
            <x-ikon name="clock" :size="16" class="mt-2 flex-none" />
            <span class="inline-flex min-h-[44px] items-center text-slate-400">{{ $jamFooter }}</span>
        </li>
    @endif
</ul>

@if ($sosial->isNotEmpty())
    <div class="mt-3 flex flex-wrap gap-1.5">
        @foreach ($sosial as $item)
            <a href="{{ $item['url'] }}"
               target="_blank" rel="noopener noreferrer"
               class="btn-icon border border-white/15 bg-white/5 text-slate-300 hover:border-white/30 hover:text-white"
               title="{{ ucfirst($item['platform']) }}">
                <x-ikon :name="$item['platform']" />
                <span class="visually-hidden">{{ ucfirst($item['platform']) }}</span>
            </a>
        @endforeach
    </div>
@endif
