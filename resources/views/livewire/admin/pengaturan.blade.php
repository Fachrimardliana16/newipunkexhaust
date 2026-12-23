<div class="space-y-5">

    {{-- ── Pemilih tab ─────────────────────────────────────────────── --}}
    <div class="-mx-3 overflow-x-auto px-3 lg:mx-0 lg:px-0">
        <div class="flex min-w-max gap-1 border-b border-line-soft" role="tablist">
            @foreach ($daftarTab as $t)
                <button type="button" role="tab"
                        wire:click="pilihTab('{{ $t['nilai'] }}')"
                        @if ($t['nilai'] === $tab) aria-current="page" @endif
                        class="flex min-h-[44px] items-center gap-2 border-b-2 px-3 text-[length:var(--t-sm)] whitespace-nowrap
                               {{ $t['nilai'] === $tab
                                    ? 'border-accent font-medium text-accent'
                                    : 'border-transparent text-muted hover:text-ink' }}">
                    <x-ikon :name="$t['ikon']" :size="17" />
                    {{ $t['label'] }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- ── Pesan hasil ─────────────────────────────────────────────── --}}
    @if ($pesanSukses)
        <div class="plate flex items-start gap-3 border-l-2 border-ok p-3 text-sm" role="status">
            <x-ikon name="check" :size="18" class="mt-0.5 flex-none text-ok" />
            <p class="flex-1">{{ $pesanSukses }}</p>
        </div>
    @endif

    @if ($galat)
        <div class="plate flex items-start gap-3 border-l-2 border-danger p-3 text-sm" role="alert">
            <x-ikon name="alert" :size="18" class="mt-0.5 flex-none text-danger" />
            <p class="flex-1">{{ $galat }}</p>
        </div>
    @endif

    @error('berkas.*')
        <div class="plate border-l-2 border-danger p-3 text-sm" role="alert">{{ $message }}</div>
    @enderror

    <form wire:submit="simpan" wire:key="form-setelan-{{ $tab }}-{{ $versi }}" class="space-y-5">

        {{-- ── Hasil uji koneksi PayPal ────────────────────────────── --}}
        @if ($tab === 'payment' && $hasilPaypal !== null)
            <div class="plate p-4 text-sm {{ $hasilPaypal['ok'] ? 'border-l-2 border-ok' : 'border-l-2 border-danger' }}"
                 role="status">
                <div class="flex items-start gap-3">
                    <x-ikon :name="$hasilPaypal['ok'] ? 'check' : 'alert'" :size="18"
                            class="mt-0.5 flex-none {{ $hasilPaypal['ok'] ? 'text-ok' : 'text-danger' }}" />
                    <div class="min-w-0 flex-1">
                        <p class="font-medium">{{ $hasilPaypal['pesan'] }}</p>

                        @if (! empty($hasilPaypal['detail']))
                            <dl class="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-xs text-muted">
                                @foreach ($hasilPaypal['detail'] as $k => $v)
                                    <dt class="part-no">{{ $k }}</dt>
                                    <dd class="tech">{{ is_scalar($v) ? $v : json_encode($v) }}</dd>
                                @endforeach
                            </dl>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- ── Email templates: penjelasan sebelum kolom ───────────── --}}
        @if ($tab === 'email_template')
            <div class="plate p-4 text-sm">
                <p class="part-no">Email Templates</p>
                <p class="mt-2 leading-relaxed text-muted">
                    Each field is pre-filled with the default message that is currently sent. Edit the text as
                    needed — if a field is left empty, the default text is used automatically. Order details,
                    item lists, addresses, totals, and action buttons are generated automatically.
                </p>
                <p class="mt-3 text-xs leading-relaxed text-dim">
                    Available placeholders:
                    <code>{order_number}</code>, <code>{customer_name}</code>, <code>{total}</code>,
                    <code>{site_name}</code>, <code>{status}</code>, <code>{payment_method}</code>,
                    <code>{payment_deadline}</code>, <code>{payment_deadline_line}</code>,
                    <code>{payment_instructions}</code>, <code>{processing_time}</code>,
                    <code>{courier}</code>, <code>{tracking_number}</code>,
                    <code>{contact_link}</code>, <code>{contact_email}</code>.
                </p>
            </div>
        @endif

        {{-- ── Kolom pengaturan ────────────────────────────────────── --}}
        @if ($tab === 'notification' && count($kelompokNotif) > 0)
            <div class="space-y-4">
                @foreach ($kelompokNotif as $kel)
                    <section class="plate overflow-hidden">
                        <div class="flex items-start gap-3 border-b border-line-soft bg-sunken px-4 py-3 lg:px-5">
                            <span class="mt-0.5 flex-none text-accent">
                                <x-ikon :name="$kel['ikon']" :size="18" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="part-no">{{ $kel['judul'] }}</p>
                                <p class="mt-0.5 text-xs text-muted">{{ $kel['deskripsi'] }}</p>
                            </div>
                        </div>

                        <div class="divide-y divide-line-soft">
                            @foreach ($kel['baris'] as $b)
                                @include('livewire.admin.partials.baris-pengaturan', ['b' => $b, 'sembunyikanKunci' => true])
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @else
            <div class="plate divide-y divide-line-soft">
                @foreach ($baris as $b)
                    @include('livewire.admin.partials.baris-pengaturan', ['b' => $b, 'sembunyikanKunci' => false])
                @endforeach
            </div>
        @endif

        {{-- ── Tindakan ────────────────────────────────────────────── --}}
        <div class="plate-up sticky bottom-[72px] z-10 flex flex-wrap items-center gap-3 p-3 lg:bottom-4">
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="simpan">
                <x-ikon name="check" :size="17" />
                <span wire:loading.remove wire:target="simpan">{{ __('site.admin.pengaturan.simpan') }} {{ $grup->label() }}</span>
                <span wire:loading wire:target="simpan">{{ __('site.admin.pengaturan.menyimpan') }}</span>
            </button>

            @if ($tab === 'email')
                {{-- Tombol uji diletakkan SEBELAH {{ __('site.admin.pengaturan.simpan') }}, bukan di bawahnya:
                     pengguna mengetik isian lalu langsung ingin tahu apakah
                     berhasil, tanpa harus menyimpan dulu. --}}
                <button type="button" class="btn btn-outline" wire:click="ujiSmtp"
                        wire:loading.attr="disabled" wire:target="ujiSmtp">
                    <span wire:loading.remove wire:target="ujiSmtp">
                        <x-ikon name="mail" :size="17" /> {{ __('site.admin.pengaturan.kirim_email_uji') }}
                    </span>
                    <span wire:loading wire:target="ujiSmtp">{{ __('site.admin.pengaturan.mengirim') }}</span>
                </button>
            @endif

            @if ($tab === 'payment')
                <button type="button" class="btn btn-outline" wire:click="ujiKoneksiPaypal"
                        wire:loading.attr="disabled" wire:target="ujiKoneksiPaypal"
                        @disabled($sedangUji)>
                    <x-ikon name="refresh" :size="17" />
                    <span wire:loading.remove wire:target="ujiKoneksiPaypal">{{ __('site.admin.pengaturan.uji_koneksi_paypal') }}</span>
                    <span wire:loading wire:target="ujiKoneksiPaypal">{{ __('site.admin.pengaturan.menghubungi_paypal') }}</span>
                </button>
            @endif

            @if ($tab === 'notification')
                <a href="{{ route('admin.notifications.index') }}" class="btn btn-outline">
                    <x-ikon name="bell" :size="17" />
                    {{ __('site.admin.pengaturan.daftar_perangkat') }}
                </a>
            @endif

            <p class="text-xs text-dim">
                {{ __('site.admin.pengaturan.berlaku_10_detik') }}
            </p>
        </div>
    </form>
@include('livewire.admin.partials.modal-konfirmasi-hapus')
</div>
