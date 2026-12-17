@php $sembunyikanKunci = $sembunyikanKunci ?? false; @endphp
        <div class="p-4 lg:p-5" wire:key="kolom-{{ $b['kunci'] }}">

            <div class="flex items-baseline justify-between gap-3">
                <label for="f-{{ $b['kunci'] }}" class="text-sm font-medium">
                    {{ $b['label'] }}
                    @if ($b['rahasia'])
                        <span class="ml-1 align-middle text-dim"><x-ikon name="lock" :size="13" /></span>
                    @endif
                </label>

                @if (! ($sembunyikanKunci ?? false))
                    <code class="part-no flex-none">{{ $b['kunci'] }}</code>
                @endif
            </div>

            @if ($b['kunci'] === 'manual_bank_accounts')
                <div class="mt-3 space-y-2">
                    @foreach ($bankRows as $i => $rek)
                        <div class="grid gap-2 sm:grid-cols-[1fr_1fr_1fr_auto]" wire:key="rekening-{{ $i }}">
                            <input type="text" wire:model="bankRows.{{ $i }}.bank"
                                   class="field" placeholder="Bank (e.g. BCA)" aria-label="Bank"
                                   maxlength="80" />
                            <input type="text" wire:model="bankRows.{{ $i }}.number"
                                   class="field tech" placeholder="Account number" aria-label="Account number"
                                   maxlength="60" />
                            <input type="text" wire:model="bankRows.{{ $i }}.holder"
                                   class="field" placeholder="Account holder" aria-label="Account holder"
                                   maxlength="120" />
                            <button type="button" wire:click="hapusRekening({{ $i }})"
                                    class="btn-icon text-danger" title="Remove account">
                                <x-ikon name="trash" :size="17" />
                                <span class="visually-hidden">Remove bank account {{ $i + 1 }}</span>
                            </button>
                        </div>
                    @endforeach

                    @error('bankRows')
                        <p class="field-error">{{ $message }}</p>
                    @enderror

                    <button type="button" wire:click="tambahRekening" class="btn btn-outline btn-sm">
                        <x-ikon name="plus" :size="15" />
                        Add bank account
                    </button>
                </div>

            @elseif ($b['rahasia'])
                {{-- Kredensial: {{ __('site.admin.pengaturan.kosong') }} berarti "jangan ubah". Nilai
                     {{ __('site.admin.pengaturan.tersimpan') }} tidak pernah dikirim ke peramban. --}}
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <input id="f-{{ $b['kunci'] }}"
                           type="password"
                           autocomplete="new-password"
                           wire:model="nilai.{{ $b['kunci'] }}"
                           placeholder="{{ $b['terisi'] ? '•••••••• '.__('site.admin.pengaturan.tersimpan').' — type to replace' : 'not set' }}"
                           class="field tech min-w-0 flex-1" />

                    @if ($b['terisi'])
                        <span class="badge badge-ok flex-none">{{ __('site.admin.pengaturan.tersimpan') }}</span>

                        <button type="button"
                                wire:click="hapusKredensial('{{ $b['kunci'] }}')"
                                wire:confirm="Delete the stored credentials? This cannot be undone."
                                class="btn-icon flex-none text-danger"
                                title="Delete stored credentials for {{ $b['label'] }}">
                            <x-ikon name="trash" :size="17" />
                            <span class="visually-hidden">Delete {{ $b['label'] }}</span>
                        </button>
                    @else
                        <span class="badge badge-neutral flex-none">{{ __('site.admin.pengaturan.kosong') }}</span>
                    @endif
                </div>

            @elseif ($b['tipe'] === 'boolean')
                <label class="mt-3 flex min-h-[44px] cursor-pointer items-center gap-2">
                    <span class="switch">
                        <input type="checkbox" wire:model="nilai.{{ $b['kunci'] }}" />
                        <span></span>
                    </span>
                    <span class="text-sm text-muted">{{ __('site.admin.pengaturan.aktifkan') }}</span>
                </label>

            @elseif ($b['tipe'] === 'select')
                <select id="f-{{ $b['kunci'] }}"
                        wire:model="nilai.{{ $b['kunci'] }}"
                        class="field mt-2">
                    <option value="">{{ __('site.admin.pengaturan.belum_dipilih') }}</option>
                    @foreach ($b['opsi'] as $opsi)
                        <option value="{{ $opsi }}">{{ $opsi }}</option>
                    @endforeach
                </select>

            @elseif ($b['tipe'] === 'textarea')
                <textarea id="f-{{ $b['kunci'] }}"
                          wire:model="nilai.{{ $b['kunci'] }}"
                          rows="3"
                          class="field mt-2"></textarea>

            @elseif ($b['tipe'] === 'image')
                {{-- Berkas diunggah saat simpan, bukan saat dipilih,
                     supaya tidak ada berkas tayang sebelum disetujui. --}}
                <div class="mt-2 space-y-2">
                    @if (filled($nilai[$b['kunci']] ?? null))
                        <img src="{{ \App\Models\ProductMedia::urlMedia($nilai[$b['kunci']]) }}"
                             alt="{{ $b['label'] }}"
                             class="h-12 w-auto rounded border border-line-soft bg-sunken object-contain p-1" />
                    @else
                        <span class="badge badge-neutral">{{ __('site.admin.pengaturan.belum_ada_berkas') }}</span>
                    @endif

                    <x-file-upload model="berkas.{{ $b['kunci'] }}"
                                   accept="image/jpeg,image/png,image/webp,image/avif"
                                   :compress="$b['kunci'] === 'site_favicon' ? 'favicon' : ($b['kunci'] === 'about_gambar' ? 'product' : 'logo')"
                                   :id="'f-'.$b['kunci']"
                                   title="Choose a new image or drop it here"
                                   hint="JPG, PNG, WebP, or AVIF · up to 5 MB" />

                    @if (in_array($b['kunci'], ['site_logo_light', 'site_logo_dark'], true))
                        <p class="text-xs leading-relaxed text-muted">
                            Use a wide image with a transparent background. The logo keeps its
                            original ratio and is never cropped.
                        </p>
                    @endif
                </div>

                @if ($berkas[$b['kunci']] ?? null)
                    <p class="tech mt-2 text-xs text-muted" wire:loading.remove
                       wire:target="berkas.{{ $b['kunci'] }}">
                        Ready to upload: {{ ukuran_berkas($berkas[$b['kunci']]->getSize()) }}
                    </p>
                    <p class="tech mt-2 text-xs text-dim" wire:loading wire:target="berkas.{{ $b['kunci'] }}">
                        {{ __('site.admin.pengaturan.mengunggah') }}
                    </p>
                @endif

            @elseif ($b['tipe'] === 'json')
                <textarea id="f-{{ $b['kunci'] }}"
                          wire:model="nilai.{{ $b['kunci'] }}"
                          rows="3"
                          spellcheck="false"
                          class="field tech mt-2 text-xs"></textarea>

            @else
                <input id="f-{{ $b['kunci'] }}"
                       type="{{ $b['tipe'] === 'email' ? 'email' : ($b['tipe'] === 'number' ? 'number' : ($b['tipe'] === 'url' ? 'url' : 'text')) }}"
                       wire:model="nilai.{{ $b['kunci'] }}"
                       class="field mt-2 {{ $b['tipe'] === 'url' ? 'tech text-xs' : '' }}" />
            @endif

            @error('nilai.'.$b['kunci'])
                <p class="field-error">{{ $message }}</p>
            @enderror

            @if ($b['bantuan'])
                <p class="mt-2 text-xs text-dim">{{ $b['bantuan'] }}</p>
            @endif
        </div>
