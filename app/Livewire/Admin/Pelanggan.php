<?php

namespace App\Livewire\Admin;

use App\Models\Role;
use App\Models\Order;
use App\Models\User;
use App\Support\CatatanAktivitas;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Pelanggan dan akun panel.
 *
 * Nama dan surel terenkripsi di tingkat aplikasi, jadi pencarian dilakukan
 * lewat sidik jari email (`email_bidx`) untuk surel, dan lewat penyaringan di
 * PHP untuk nama. Cara itu dipilih karena sidik jari bersifat tepat-cocok:
 * HMAC tidak dapat di-LIKE sebagian. Menyaring nama di PHP membatasi jumlah
 * baris yang diproses dengan memakai halaman yang sedang dilihat.
 *
 * Larangan yang ditegakkan di server, bukan hanya disembunyikan di antarmuka:
 *
 *   - Akun sendiri tidak dapat diblokir atau diturunkan perannya. Mengunci
 *     diri sendiri dari panel tidak dapat dibatalkan dari dalam panel.
 *   - Admin tidak dapat mengubah peran super admin. Tanpa aturan ini, seorang
 *     admin dapat menaikkan dirinya sendiri menjadi super admin.
 *   - Super admin terakhir tidak dapat diturunkan. Tanpa itu, tidak ada lagi
 *     yang boleh mengubah kredensial pembayaran dan mengelola admin.
 */
#[Layout('layouts.admin')]
class Pelanggan extends KomponenAdmin
{
    use WithPagination;

    #[Url(as: 'cari', history: true)]
    public string $cari = '';

    #[Url(as: 'peran', history: true)]
    public string $peran = 'semua';

    #[Url(as: 'status', history: true)]
    public string $status = 'semua';

    public ?int $dipilih = null;

    public ?string $pesan = null;

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function aturPeran(string $nilai): void
    {
        $this->peran = in_array($nilai, ['semua', ...Role::slugSemua()], true) ? $nilai : 'semua';
        $this->resetPage();
    }

    public function aturStatus(string $nilai): void
    {
        $this->status = in_array($nilai, ['semua', 'aktif', 'diblokir'], true) ? $nilai : 'semua';
        $this->resetPage();
    }

    public function buka(int $id): void
    {
        $pengguna = User::query()->find($id);

        if ($pengguna === null) {
            $this->dipilih = null;

            return;
        }

        // Peran tanpa izin kelola akun hanya boleh melihat pelanggan. Akun
        // panel (terutama Super Admin) membawa data yang bukan urusan sales.
        if (! auth()->user()?->role->punya('akun') && ! $pengguna->role->adalah('customer')) {
            abort(403);
        }

        $this->dipilih = $id;
    }

    public function tutup(): void
    {
        $this->dipilih = null;
    }

    /**
     * Memblokir atau membuka blokir akun.
     *
     * Akun sendiri ditolak. Memblokir diri sendiri berarti kehilangan akses
     * panel, dan pemulihannya harus dilakukan dari luar aplikasi.
     */
    public function ubahBlokir(int $id): void
    {
        $this->authorize('kelolaAkun', User::class);

        $pengguna = User::query()->findOrFail($id);
        $saya = auth()->user();

        if ($saya !== null && $saya->id === $pengguna->id) {
            $this->addError('umum', __('site.msg.pelanggan.tidak_dapat_diblokir'));

            return;
        }

        if ($saya !== null && ! $saya->role->mencakup($pengguna->role)) {
            $this->addError('umum', 'Akun ini memiliki izin yang melebihi izin akun Anda.');

            return;
        }

        // Pengelola akun tidak boleh diblokir oleh yang tidak berwenang.
        if ($saya !== null && ! $saya->role->punya('akun') && $pengguna->role->punya('akun')) {
            $this->addError('umum', __('site.msg.pelanggan.super_blokir_super'));

            return;
        }

        // Super admin terakhir tidak dapat diblokir, sama seperti tidak dapat
        // diturunkan: tanpa satu pun super admin, tidak ada yang bisa mengelola
        // admin dan kredensial pembayaran.
        if (! $pengguna->is_blocked && $pengguna->role->punya('akun') && $this->superAdminTersisa() <= 1) {
            $this->addError('umum', __('site.msg.pelanggan.super_terakhir_blokir'));

            return;
        }

        $pengguna->update(['is_blocked' => ! $pengguna->is_blocked]);

        CatatanAktivitas::catat(
            $pengguna->is_blocked ? 'pengguna.diblokir' : 'pengguna.dibuka',
            ['email_hash' => $pengguna->email_bidx],
            auth()->id(),
            $pengguna,
        );

        $this->pesan = $pengguna->is_blocked ? __('site.msg.pelanggan.diblokir') : 'Account unblocked.';
    }

    /**
     * Mengubah peran akun.
     *
     * Batasannya diperiksa di server: admin tidak boleh menyentuh akun super
     * admin, tidak boleh menaikkan siapa pun menjadi super admin, dan tidak
     * ada yang boleh menurunkan super admin terakhir.
     */
    public function ubahPeran(int $id, string $peranBaru): void
    {
        // Mengubah peran berarti mengubah siapa yang boleh masuk panel.
        $this->authorize('kelolaAkun', User::class);

        $saya = auth()->user();

        if ($saya === null) {
            return;
        }

        $tujuan = Role::cari($peranBaru);

        if ($tujuan === null) {
            $this->addError('umum', __('site.msg.pelanggan.peran_tidak_dikenal'));

            return;
        }

        $pengguna = User::query()->findOrFail($id);

        if ($saya->id === $pengguna->id) {
            $this->addError('umum', __('site.msg.pelanggan.peran_sendiri'));

            return;
        }

        if (! $saya->role->punya('akun')) {
            $this->addError('umum', __('site.msg.pelanggan.hanya_super_ubah'));

            return;
        }

        if (! $saya->role->mencakup($pengguna->role) || ! $saya->role->mencakup($tujuan)) {
            $this->addError('umum', 'Anda tidak dapat mengubah peran akun yang izinnya melebihi izin akun Anda.');

            return;
        }

        if ($pengguna->role->adalah($tujuan->slug)) {
            return;
        }

        // Menurunkan super admin terakhir akan membuat panel kehilangan satu-
        // satunya akun yang boleh mengelola admin dan kredensial pembayaran.
        if ($pengguna->role->punya('akun') && ! $tujuan->punya('akun') && $this->superAdminTersisa() <= 1) {
            $this->addError('umum', __('site.msg.pengguna.super_terakhir_turun'));

            return;
        }

        $lama = $pengguna->role;

        $pengguna->update(['role' => $tujuan->slug]);

        CatatanAktivitas::catat('pengguna.peran', [
            'dari' => $lama->value,
            'ke' => $tujuan->slug,
        ], auth()->id(), $pengguna);

        $this->pesan = 'Role changed to '.$tujuan->label().'.';
    }

    /**
     * Hapus akun pelanggan permanen. Khusus Super Admin.
     *
     * Riwayat pesanan TIDAK ikut dihapus: baris pesanan adalah catatan uang
     * dan laporan penjualan. Sebelum akun dihapus, alamat surel dan telepon
     * akun disalin ke kolom tamu pada pesanannya (yang masih kosong) dan
     * `user_id` dikosongkan, sehingga pesanan lama tetap menyimpan kontak
     * pembeli meski akunnya sudah tidak ada.
     */
    public function hapus(int $id): void
    {
        $this->wajibKonfirmasiHapus();
        $this->authorize('hapusData', User::class);

        $saya = auth()->user();
        $pengguna = User::query()->withCount('orders')->findOrFail($id);

        if ($saya !== null && $saya->id === $pengguna->id) {
            $this->addError('umum', __('site.msg2.pelanggan.tidak_dapat_dihapus'));

            return;
        }

        if ($saya !== null && ! $saya->role->mencakup($pengguna->role)) {
            $this->addError('umum', 'Akun ini memiliki izin yang melebihi izin akun Anda.');

            return;
        }

        if ($pengguna->role->punya('akun') && $this->superAdminTersisa() <= 1) {
            $this->addError('umum', __('site.msg2.pelanggan.super_terakhir_hapus'));

            return;
        }

        $jumlahPesanan = (int) $pengguna->orders_count;

        DB::transaction(function () use ($pengguna, $saya): void {
            Order::query()
                ->where('user_id', $pengguna->id)
                ->orderBy('id')
                ->get()
                ->each(function (Order $order) use ($pengguna): void {
                    if (blank($order->guest_email)) {
                        $order->guest_email = $pengguna->email;
                    }

                    if (blank($order->guest_phone)) {
                        $order->guest_phone = $pengguna->phone_number;
                    }

                    $order->user_id = null;
                    $order->save();
                });

            CatatanAktivitas::catat('pengguna.dihapus', [
                'peran' => $pengguna->role->value,
                'pesanan_tetap' => $pengguna->orders_count,
            ], $saya?->id, $pengguna);

            $pengguna->delete();
        });

        $this->dipilih = null;
        $this->pesan = $jumlahPesanan > 0
            ? __('site.msg.pelanggan.dihapus').' '.$jumlahPesanan.' order(s) were kept with the buyer details preserved.'
            : __('site.msg.pelanggan.dihapus');
    }

    private function superAdminTersisa(): int
    {
        $slug = array_map(fn (Role $r): string => $r->slug, array_filter(Role::urut(), fn (Role $r): bool => $r->punya('akun')));

        return User::query()->whereIn('role', $slug)->count();
    }

    public function render(): View
    {
        $bolehAkun = (bool) auth()->user()?->role->punya('akun');

        // Tanpa izin kelola akun, halaman ini hanya menampilkan pelanggan.
        // Akun panel — terutama Super Admin — tidak boleh terlihat oleh sales.
        $penggunaTerlihat = fn () => User::query()
            ->when(! $bolehAkun, fn ($q) => $q->where('role', 'customer'));

        $peranAktif = $bolehAkun ? $this->peran : 'customer';

        $daftar = $penggunaTerlihat()
            ->when($peranAktif !== 'semua', fn ($q) => $q->where('role', $peranAktif))
            ->when($this->status === 'aktif', fn ($q) => $q->where('is_blocked', false))
            ->when($this->status === 'diblokir', fn ($q) => $q->where('is_blocked', true))
            ->withCount('orders')
            ->withSum('orders as total_belanja', 'grand_total')
            ->orderByDesc('id')
            ->paginate(20);

        // Pencarian nama dilakukan setelah halaman diambil, karena kolomnya
        // terenkripsi dan tidak dapat di-LIKE. Pencarian surel memakai sidik
        // jari, yang bersifat tepat-cocok.
        if ($this->cari !== '') {
            $kata = mb_strtolower($this->cari);

            $cocok = $penggunaTerlihat()
                ->denganEmail($this->cari)
                ->pluck('id')
                ->all();

            $daftar->setCollection(
                $daftar->getCollection()
                    ->filter(fn (User $u) => in_array($u->id, $cocok, true)
                        || str_contains(mb_strtolower((string) $u->name), $kata)
                        || str_contains(mb_strtolower((string) $u->phone_number), $kata))
                    ->values()
            );
        }

        $rinci = $this->dipilih === null
            ? null
            : $penggunaTerlihat()->withCount('orders')->find($this->dipilih);

        return view('livewire.admin.pelanggan', [
            'daftar' => $daftar,
            'rinci' => $rinci,
            'pesananRinci' => $rinci === null
                ? collect()
                : Order::query()
                    ->where('user_id', $rinci->id)
                    ->orderByDesc('id')
                    ->take(10)
                    ->get(),
            'jumlah' => [
                'semua' => $penggunaTerlihat()->count(),
                'pelanggan' => $penggunaTerlihat()->where('role', 'customer')->count(),
                'panel' => $bolehAkun ? User::query()->where('role', '!=', 'customer')->count() : 0,
                'diblokir' => $penggunaTerlihat()->where('is_blocked', true)->count(),
            ],
            'daftarPeran' => $bolehAkun
                ? Role::urut()
                : array_values(array_filter(Role::urut(), fn (Role $r): bool => $r->adalah('customer'))),
            'superAdminTerakhir' => $this->superAdminTersisa(),
        ])->layout('layouts.admin', ['judul' => 'Customers', 'bagian' => __('site.admin.nav.penjualan')]);
    }
}
