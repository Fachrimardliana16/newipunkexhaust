<?php

namespace App\Livewire\Admin;

use App\Enums\PeranPengguna;
use App\Models\User;
use App\Support\BlindIndex;
use App\Support\CatatanAktivitas;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;

/**
 * Pengguna & Peran — halaman khusus akun panel.
 *
 * Berbeda dari halaman Pelanggan: di sana yang ditampilkan pembeli, di sini
 * yang ditampilkan orang yang boleh masuk panel. Keduanya sengaja dipisah
 * karena pertanyaannya berbeda — "siapa yang belanja" dan "siapa yang boleh
 * mengubah toko" tidak sebaiknya dijawab dari satu daftar panjang.
 *
 * Perubahan peran dan blokir memakai aturan yang SAMA dengan halaman
 * Pelanggan, bukan salinan yang bisa menyimpang: tidak boleh menaikkan
 * peran sendiri, admin biasa tidak boleh menyentuh super admin, dan super
 * admin terakhir tidak boleh diturunkan. Aturan itu ditegakkan di server
 * lewat KebijakanPanel, bukan disembunyikan dari antarmuka — permintaan
 * Livewire dapat dikirim langsung tanpa melewati tombol.
 */
#[Layout('layouts.admin')]
class PenggunaPeran extends KomponenAdmin
{
    /** Akun yang sedang dibuka di panel rincian. */
    public ?int $dipilih = null;

    public ?string $pesan = null;

    public string $namaBaru = '';

    public string $emailBaru = '';

    public string $passwordBaru = '';

    public string $passwordBaruKonfirmasi = '';

    public string $peranBaru = 'sales';

    /** Akun panel: peran selain Pelanggan. */
    public function akunPanel(): Paginator
    {
        return User::query()
            ->whereIn('role', [
                PeranPengguna::Sales->value,
                PeranPengguna::Admin->value,
                PeranPengguna::SuperAdmin->value,
            ])
            ->withCount('orders')
            ->orderBy('role')
            ->orderByDesc('id')
            ->paginate(20);
    }

    /** Jumlah akun per peran, untuk ringkasan di kepala halaman. */
    public function hitungan(): array
    {
        return [
            PeranPengguna::Sales->value => User::query()->where('role', PeranPengguna::Sales->value)->count(),
            PeranPengguna::Admin->value => User::query()->where('role', PeranPengguna::Admin->value)->count(),
            PeranPengguna::SuperAdmin->value => User::query()->where('role', PeranPengguna::SuperAdmin->value)->count(),
            PeranPengguna::Customer->value => User::query()->where('role', PeranPengguna::Customer->value)->count(),
        ];
    }

    /**
     * Matriks kewenangan: apa yang boleh dilakukan tiap peran.
     *
     * Diambil dari KebijakanPanel supaya tampilan tidak pernah berbeda dari
     * yang benar-benar ditegakkan di server. Menulis daftar ini dua kali —
     * sekali di kebijakan, sekali di tampilan — berarti keduanya akan
     * menyimpang pada perubahan berikutnya.
     *
     * Peran dihitung lewat Gate dengan pengguna sungguhan dari basis data.
     * Membuat User dari larik tidak cukup: kolom `role` ber-cast enum, dan
     * cast hanya berjalan saat model dibaca dari basis data — bukan saat
     * dibuat dengan `new User([...])`. Akhirnya setiap pemeriksaan mengembalikan
     * false dan matriks tampil kosong tanpa gejala kesalahan.
     *
     * @return array<int, array{tindakan: string, sales: bool, admin: bool, super: bool}>
     */
    public function matriks(): array
    {
        $ambil = fn (string $peran): ?User => User::query()->where('role', $peran)->first();

        $sales = $ambil(PeranPengguna::Sales->value);
        $admin = $ambil(PeranPengguna::Admin->value);
        $super = $ambil(PeranPengguna::SuperAdmin->value);

        $izin = fn (?User $u, string $kemampuan): bool => $u !== null
            && Gate::forUser($u)->allows($kemampuan, User::class);

        return [
            ['tindakan' => 'Process orders, customers, replies', 'sales' => $izin($sales, 'kelolaSales'), 'admin' => $izin($admin, 'kelolaSales'), 'super' => $izin($super, 'kelolaSales')],
            ['tindakan' => 'Manage products, categories, coupons, couriers', 'sales' => $izin($sales, 'kelolaKatalog'), 'admin' => $izin($admin, 'kelolaKatalog'), 'super' => $izin($super, 'kelolaKatalog')],
            ['tindakan' => 'Manage site content (hero, gallery, FAQ)', 'sales' => $izin($sales, 'kelolaKonten'), 'admin' => $izin($admin, 'kelolaKonten'), 'super' => $izin($super, 'kelolaKonten')],
            ['tindakan' => 'Change site settings & payment credentials', 'sales' => $izin($sales, 'aturSitus'), 'admin' => $izin($admin, 'aturSitus'), 'super' => $izin($super, 'aturSitus')],
            ['tindakan' => 'Unblock IP addresses', 'sales' => $izin($sales, 'bukaBlokir'), 'admin' => $izin($admin, 'bukaBlokir'), 'super' => $izin($super, 'bukaBlokir')],
            ['tindakan' => 'Change roles & manage panel accounts', 'sales' => $izin($sales, 'kelolaAkun'), 'admin' => $izin($admin, 'kelolaAkun'), 'super' => $izin($super, 'kelolaAkun')],
        ];
    }

    /** Tambah akun panel baru (Sales/Admin/Super Admin) oleh Super Admin. */
    public function tambahPengguna(): void
    {
        $this->authorize('kelolaAkun', User::class);
        $this->pesan = null;
        $this->resetErrorBag();

        $this->validate([
            'namaBaru' => ['required', 'string', 'min:2', 'max:80'],
            'emailBaru' => ['required', 'email', 'max:120'],
            'peranBaru' => ['required', 'in:'.implode(',', [PeranPengguna::Sales->value, PeranPengguna::Admin->value, PeranPengguna::SuperAdmin->value])],
            'passwordBaru' => ['required', 'string', 'min:8', 'max:72'],
            'passwordBaruKonfirmasi' => ['required', 'string', 'same:passwordBaru'],
        ], [
            'passwordBaruKonfirmasi.same' => 'Konfirmasi password tidak cocok.',
        ], [
            'namaBaru' => 'Nama',
            'emailBaru' => 'Email',
            'peranBaru' => 'Role',
            'passwordBaru' => 'Password',
            'passwordBaruKonfirmasi' => 'Konfirmasi password',
        ]);

        $email = mb_strtolower(trim($this->emailBaru));

        if (User::query()->where('email_bidx', BlindIndex::buat($email, 'email_bidx'))->exists()) {
            $this->addError('emailBaru', 'Email ini sudah dipakai akun lain.');

            return;
        }

        $baru = User::query()->create([
            'name' => trim($this->namaBaru),
            'email' => $email,
            'password' => $this->passwordBaru,
            'role' => PeranPengguna::from($this->peranBaru),
        ]);

        CatatanAktivitas::catat('pengguna.dibuat', [
            'peran' => $baru->role->value,
        ], auth()->id(), $baru);

        $this->reset(['namaBaru', 'emailBaru', 'passwordBaru', 'passwordBaruKonfirmasi']);
        $this->peranBaru = 'sales';
        $this->pesan = 'Akun panel ditambahkan: '.$email.' ('.$baru->role->label().').';
    }

    public function buka(int $id): void
    {
        $this->dipilih = $id;
    }

    public function tutup(): void
    {
        $this->dipilih = null;
    }

    /**
     * Mengubah peran akun panel.
     *
     * Aturan lengkap ada di halaman Pelanggan; di sini yang diperiksa adalah
     * hal yang khusus untuk halaman ini: akun yang sedang dipakai tidak boleh
     * diubah perannya. Bila aturan di Pelanggan berubah, ubah di sana — bukan
     * di sini — supaya hanya ada satu tempat yang perlu diperiksa.
     */
    public function ubahPeran(int $id, string $peranBaru): void
    {
        $this->authorize('kelolaAkun', User::class);

        $saya = auth()->user();
        $tujuan = PeranPengguna::tryFrom($peranBaru);

        if ($saya === null || $tujuan === null) {
            return;
        }

        // Halaman ini hanya mengelola akun panel. Menjadikan seseorang
        // Pelanggan dari sini berarti menurunkannya keluar dari panel — itu
        // tindakan halaman Pelanggan, bukan halaman ini.
        if ($tujuan === PeranPengguna::Customer) {
            $this->addError('umum', __('site.msg.pengguna.turunkan_lewat_pelanggan'));

            return;
        }

        if ($saya->id === $id) {
            $this->addError('umum', __('site.msg.pelanggan.peran_sendiri'));

            return;
        }

        $pengguna = User::query()->findOrFail($id);

        if ($pengguna->role === PeranPengguna::Customer) {
            $this->addError('umum', __('site.msg.pengguna.naikkan_lewat_pelanggan'));

            return;
        }

        if (! $saya->role->bisaUbahKredensial()) {
            $this->addError('umum', __('site.msg.pelanggan.hanya_super_ubah'));

            return;
        }

        if ($pengguna->role->bisaUbahKredensial() && ! $tujuan->bisaUbahKredensial()
            && User::query()->where('role', PeranPengguna::SuperAdmin->value)->count() <= 1) {
            $this->addError('umum', __('site.msg.pengguna.super_terakhir_turun'));

            return;
        }

        $lama = $pengguna->role;
        $pengguna->update(['role' => $tujuan]);

        CatatanAktivitas::catat('pengguna.peran', [
            'dari' => $lama->value,
            'ke' => $tujuan->value,
        ], $saya->id, $pengguna);

        $this->pesan = 'Role changed to '.$tujuan->label().'.';
    }

    public function ubahBlokir(int $id): void
    {
        $this->authorize('kelolaAkun', User::class);

        $saya = auth()->user();

        if ($saya === null) {
            return;
        }

        $pengguna = User::query()->findOrFail($id);

        if ($saya->id === $pengguna->id) {
            $this->addError('umum', __('site.msg.pelanggan.tidak_dapat_diblokir'));

            return;
        }

        if (! $saya->role->bisaUbahKredensial() && $pengguna->role->bisaUbahKredensial()) {
            $this->addError('umum', __('site.msg.pelanggan.super_blokir_super'));

            return;
        }

        if (! $pengguna->is_blocked && $pengguna->role->bisaUbahKredensial()
            && User::query()->where('role', PeranPengguna::SuperAdmin->value)->count() <= 1) {
            $this->addError('umum', __('site.msg.pelanggan.super_terakhir_blokir'));

            return;
        }

        $pengguna->update(['is_blocked' => ! $pengguna->is_blocked]);

        CatatanAktivitas::catat(
            $pengguna->is_blocked ? 'pengguna.diblokir' : 'pengguna.dibuka',
            ['email_hash' => $pengguna->email_bidx],
            $saya->id,
            $pengguna,
        );

        $this->pesan = $pengguna->is_blocked ? __('site.msg.pelanggan.diblokir') : 'Account unblocked.';
    }

    public function render(): View
    {
        return view('livewire.admin.pengguna-peran', [
            'judul' => 'Users & Roles',
            'bagian' => __('site.admin.nav.sistem'),
            'akun' => $this->akunPanel(),
            'hitungan' => $this->hitungan(),
            'matriks' => $this->matriks(),
            'dipilihDetail' => $this->dipilih === null
                ? null
                : User::query()->withCount('orders')->find($this->dipilih),
        ])->layout('layouts.admin', [
            'judul' => 'Users & Roles',
            'bagian' => __('site.admin.nav.sistem'),
        ]);
    }
}
