{{-- {{ __('site.admin.pengguna_peran.judul') }} — akun yang boleh masuk panel.

     Dipisahkan dari halaman Pelanggan karena pertanyaannya berbeda: halaman
     itu menjawab "siapa yang belanja", halaman ini "siapa yang boleh mengubah
     toko". Matriks kewenangan di bawah dibaca dari KebijakanPanel, bukan
     ditulis ulang di sini, supaya tampilan tidak pernah berbeda dari yang
     benar-benar ditegakkan di server. --}}
<div class="space-y-5">

    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="part-no">{{ __('site.admin.pengguna_peran.eyebrow') }}</p>
            <h1 class="mt-1 font-display text-2xl font-semibold">Users &amp; {{ __('site.admin.pengguna_peran.peran') }}</h1>
            <p class="mt-1 text-sm text-muted">
                {{ __('site.admin.pengguna_peran.keterangan') }}
            </p>
        </div>

        <a href="{{ route('admin.customers.index') }}" class="btn btn-outline">
            <x-ikon name="users" :size="16" />
            {{ __('site.admin.pengguna_peran.halaman_pelanggan') }}
        </a>
    </div>

    @if ($pesan)
        <div class="plate border-l-2 border-ok p-3 text-sm" role="status">{{ $pesan }}</div>
    @endif

    @error('umum')
        <div class="plate border-l-2 border-danger p-3 text-sm" role="alert">{{ $message }}</div>
    @enderror

    {{-- ── Ringkasan peran ──────────────────────────────────────────── --}}
    {{-- Tambah akun panel --}}
    <form wire:submit="tambahPengguna" class="plate space-y-4 p-4">
        <div>
            <h2 class="font-display text-lg font-semibold">Tambah akun panel</h2>
            <p class="mt-0.5 text-xs text-dim">Buat akun baru dengan role Sales, Admin, atau Super Admin.</p>
        </div>
        @error('umum') <p class="field-error">{{ $message }}</p> @enderror
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="pengguna-baru-nama" class="text-sm">Nama</label>
                <input id="pengguna-baru-nama" type="text" wire:model="namaBaru" class="field mt-1" maxlength="80" required autocomplete="off">
                @error('namaBaru') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pengguna-baru-email" class="text-sm">Email</label>
                <input id="pengguna-baru-email" type="email" wire:model="emailBaru" class="field mt-1" maxlength="120" required autocomplete="off">
                @error('emailBaru') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pengguna-baru-peran" class="text-sm">Role</label>
                <select id="pengguna-baru-peran" wire:model="peranBaru" class="field mt-1">
                    @foreach ([\App\Enums\PeranPengguna::Sales, \App\Enums\PeranPengguna::Admin, \App\Enums\PeranPengguna::SuperAdmin] as $peranOpsi)
                        <option value="{{ $peranOpsi->value }}">{{ $peranOpsi->label() }}</option>
                    @endforeach
                </select>
                @error('peranBaru') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pengguna-baru-password" class="text-sm">Password (min. 8 karakter)</label>
                <input id="pengguna-baru-password" type="password" wire:model="passwordBaru" class="field mt-1" required autocomplete="new-password">
                @error('passwordBaru') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pengguna-baru-konfirmasi" class="text-sm">Ulangi password</label>
                <input id="pengguna-baru-konfirmasi" type="password" wire:model="passwordBaruKonfirmasi" class="field mt-1" required autocomplete="new-password">
                @error('passwordBaruKonfirmasi') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn btn-primary w-full sm:w-auto" wire:loading.attr="disabled" wire:target="tambahPengguna">
                    <x-ikon name="plus" :size="16" />
                    <span wire:loading.remove wire:target="tambahPengguna">Tambah akun</span>
                    <span wire:loading wire:target="tambahPengguna">Menyimpan…</span>
                </button>
            </div>
        </div>
    </form>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        @php
            $kartu = [
                ['label' => 'Super Admin', 'nilai' => $hitungan[\App\Enums\PeranPengguna::SuperAdmin->value], 'catatan' => 'Semua menu & System', 'ikon' => 'shield'],
                ['label' => 'Admin', 'nilai' => $hitungan[\App\Enums\PeranPengguna::Admin->value], 'catatan' => 'Sales, Catalog, Site', 'ikon' => 'users'],
                ['label' => 'Sales', 'nilai' => $hitungan[\App\Enums\PeranPengguna::Sales->value], 'catatan' => 'Hanya menu Sales', 'ikon' => 'cart'],
            ];
        @endphp

        @foreach ($kartu as $k)
            <div class="plate p-4">
                <div class="flex items-center justify-between">
                    <p class="part-no">{{ $k['label'] }}</p>
                    <x-ikon :name="$k['ikon']" :size="17" class="text-dim" />
                </div>
                <p class="tech mt-3 text-xl font-medium">{{ $k['nilai'] }}</p>
                <p class="mt-1 text-xs text-dim">{{ $k['catatan'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- ── Matriks kewenangan ────────────────────────────────────────
         Barisnya tindakan, kolomnya peran. Centang berarti peran itu boleh.
         Sumbernya KebijakanPanel: apa yang tertulis di sini adalah apa yang
         benar-benar diperiksa server saat tindakan dijalankan. --}}
    <div class="plate overflow-hidden">
        <div class="border-b border-line-soft p-3">
            <h2 class="font-medium">{{ __('site.admin.pengguna_peran.kewenangan') }}</h2>
            <p class="mt-0.5 text-xs text-dim">
                {{ __('site.admin.pengguna_peran.kebijakan_catatan') }}
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-line-soft text-left">
                        <th class="p-3 font-medium"><span class="part-no">{{ __('site.admin.pengguna_peran.tindakan') }}</span></th>
                        <th class="p-3 text-center font-medium"><span class="part-no">Sales</span></th>
                        <th class="p-3 text-center font-medium"><span class="part-no">Admin</span></th>
                        <th class="p-3 text-center font-medium"><span class="part-no">Super Admin</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($matriks as $baris)
                        <tr class="border-b border-line-soft last:border-0">
                            <td class="p-3">{{ $baris['tindakan'] }}</td>
                            <td class="p-3 text-center">
                                @if ($baris['sales'])
                                    <x-ikon name="check" :size="16" class="mx-auto text-ok" />
                                    <span class="visually-hidden">{{ __('site.admin.pengguna_peran.boleh') }}</span>
                                @else
                                    <span class="text-dim" aria-label="{{ __('site.admin.pengguna_peran.tidak_boleh') }}">—</span>
                                @endif
                            </td>
                            <td class="p-3 text-center">
                                @if ($baris['admin'])
                                    <x-ikon name="check" :size="16" class="mx-auto text-ok" />
                                    <span class="visually-hidden">{{ __('site.admin.pengguna_peran.boleh') }}</span>
                                @else
                                    <span class="text-dim" aria-label="{{ __('site.admin.pengguna_peran.tidak_boleh') }}">—</span>
                                @endif
                            </td>
                            <td class="p-3 text-center">
                                @if ($baris['super'])
                                    <x-ikon name="check" :size="16" class="mx-auto text-ok" />
                                    <span class="visually-hidden">{{ __('site.admin.pengguna_peran.boleh') }}</span>
                                @else
                                    <span class="text-dim" aria-label="{{ __('site.admin.pengguna_peran.tidak_boleh') }}">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- ── Daftar akun panel ───────────────────────────────────────── --}}
    <div class="plate overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-line-soft text-left">
                        <th class="p-3 font-medium"><span class="part-no">{{ __('site.admin.pengguna_peran.nama') }}</span></th>
                        <th class="p-3 font-medium"><span class="part-no">{{ __('site.admin.pengguna_peran.peran') }}</span></th>
                        <th class="p-3 font-medium"><span class="part-no">{{ __('site.admin.pengguna_peran.status') }}</span></th>
                        <th class="p-3 text-right font-medium"><span class="part-no">{{ __('site.admin.pengguna_peran.pesanan') }}</span></th>
                        <th class="p-3"><span class="visually-hidden">{{ __('site.admin.pengguna_peran.tindakan') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($akun as $u)
                        <tr class="border-b border-line-soft last:border-0 hover:bg-sunken" wire:key="pengguna-{{ $u->id }}">
                            <td class="p-3">
                                <p class="font-medium">{{ $u->name }}</p>
                                <p class="tech text-xs text-dim">{{ $u->email }}</p>
                            </td>

                            <td class="p-3">
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[length:var(--t-xs)]
                                             {{ $u->role === \App\Enums\PeranPengguna::SuperAdmin ? 'bg-brass/12 text-brass' : 'bg-sunken text-muted' }}">
                                    <x-ikon name="shield" :size="12" />
                                    {{ $u->role->label() }}
                                </span>
                            </td>

                            <td class="p-3">
                                @if ($u->is_blocked)
                                    <span class="text-xs text-danger">{{ __('site.admin.pengguna_peran.diblokir') }}</span>
                                @else
                                    <span class="text-xs text-muted">{{ __('site.admin.pengguna_peran.aktif') }}</span>
                                @endif
                            </td>

                            <td class="tech p-3 text-right">{{ $u->orders_count }}</td>

                            <td class="p-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" wire:click="buka({{ $u->id }})"
                                            class="btn-icon btn-icon-sm" title="{{ __('site.admin.pengguna_peran.rincian') }}">
                                        <x-ikon name="eye" :size="15" />
                                        <span class="visually-hidden">{{ __('site.admin.pengguna_peran.rincian') }} {{ $u->name }}</span>
                                    </button>

                                    <button type="button" wire:click="ubahBlokir({{ $u->id }})"
                                            wire:confirm="{{ $u->is_blocked ? 'Unblock' : 'Block' }} {{ $u->name }}?"
                                            class="btn-icon btn-icon-sm hover:text-danger"
                                            title="{{ $u->is_blocked ? 'Unblock' : 'Block' }}">
                                        <x-ikon :name="$u->is_blocked ? 'refresh' : 'lock'" :size="15" />
                                        <span class="visually-hidden">{{ $u->is_blocked ? 'Unblock' : 'Block' }} {{ $u->name }}</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-sm text-muted">
                                {{ __('site.admin.pengguna_peran.belum_ada_akun') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($akun->hasPages())
            <div class="border-t border-line-soft p-3">{{ $akun->links() }}</div>
        @endif
    </div>

    {{-- ── Panel rincian ────────────────────────────────────────────── --}}
    @if ($dipilihDetail)
        <div class="plate space-y-3 p-4" wire:key="rincian-{{ $dipilihDetail->id }}">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="part-no">{{ __('site.admin.pengguna_peran.rincian') }} — account</p>
                    <h2 class="mt-1 font-display text-lg font-semibold">{{ $dipilihDetail->name }}</h2>
                    <p class="tech text-xs text-dim">{{ $dipilihDetail->email }}</p>
                </div>

                <button type="button" wire:click="tutup" class="btn-icon btn-icon-sm" title="{{ __('site.admin.pengguna_peran.tutup') }}">
                    <x-ikon name="close" :size="16" />
                    <span class="visually-hidden">{{ __('site.admin.pengguna_peran.tutup') }} details</span>
                </button>
            </div>

            <dl class="grid gap-3 text-sm sm:grid-cols-3">
                <div>
                    <dt class="part-no">{{ __('site.admin.pengguna_peran.peran') }} — current</dt>
                    <dd class="mt-1">{{ $dipilihDetail->role->label() }}</dd>
                </div>
                <div>
                    <dt class="part-no">{{ __('site.admin.pengguna_peran.pesanan') }}</dt>
                    <dd class="mt-1">{{ $dipilihDetail->orders_count }}</dd>
                </div>
                <div>
                    <dt class="part-no">{{ __('site.admin.pengguna_peran.status') }}</dt>
                    <dd class="mt-1">{{ $dipilihDetail->is_blocked ? __('site.admin.pengguna_peran.diblokir') : __('site.admin.pengguna_peran.aktif') }}</dd>
                </div>
            </dl>

            {{-- {{ __('site.admin.pengguna_peran.ubah_peran') }}.

                 Hanya tersedia bagi yang berwenang (super admin), dan akun
                 sendiri dikecualikan — tombol disembunyikan sekaligus ditolak
                 di server. Menyembunyikan tombol saja tidak cukup: permintaan
                 Livewire bisa dikirim langsung tanpa melewati antarmuka. --}}
            @can('kelolaAkun', \App\Models\User::class)
                <div class="border-t border-line-soft pt-3">
                    <p class="part-no">{{ __('site.admin.pengguna_peran.ubah_peran') }}</p>

                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ([\App\Enums\PeranPengguna::Sales, \App\Enums\PeranPengguna::Admin, \App\Enums\PeranPengguna::SuperAdmin] as $peran)
                            <button type="button"
                                    wire:click="ubahPeran({{ $dipilihDetail->id }}, '{{ $peran->value }}')"
                                    wire:confirm="Change {{ $dipilihDetail->name }}’s role to {{ $peran->label() }}?"
                                    @disabled(auth()->id() === $dipilihDetail->id || $dipilihDetail->role === $peran)
                                    class="btn btn-outline btn-sm disabled:opacity-40">
                                Make {{ $peran->label() }}
                            </button>
                        @endforeach
                    </div>

                    @if (auth()->id() === $dipilihDetail->id)
                        <p class="mt-2 text-xs text-dim">
                            {{ __('site.admin.pengguna_peran.akun_sendiri') }}
                        </p>
                    @endif
                </div>
            @endcan
        </div>
    @endif
</div>
