<?php

namespace App\Livewire\Admin;

use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Riwayat pengiriman email untuk admin.
 *
 * Menampilkan email yang gagal terkirim (misalnya karena batas kirim harian
 * hosting) beserta penyebab yang dapat dibaca manusia, saran perbaikan, dan
 * kalimat yang dapat disampaikan ke pembeli. Email yang berhasil juga dapat
 * difilter untuk memastikan sistem pengiriman bekerja.
 */
#[Layout('layouts.admin')]
class LogEmail extends KomponenAdmin
{
    use WithPagination;

    #[Url(as: 'status', history: true)]
    public string $status = EmailLog::STATUS_GAGAL;

    #[Url(as: 'jenis', history: true)]
    public string $jenis = 'semua';

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedJenis(): void
    {
        $this->resetPage();
    }

    public function aturStatus(string $nilai): void
    {
        $sah = [EmailLog::STATUS_GAGAL, EmailLog::STATUS_TERKIRIM, EmailLog::STATUS_MENGIRIM, 'semua'];

        $this->status = in_array($nilai, $sah, true) ? $nilai : EmailLog::STATUS_GAGAL;
        $this->resetPage();
    }

    /**
     * Kosongkan seluruh catatan pengiriman email. Khusus Super Admin.
     *
     * Hanya metadata pengiriman yang dihapus — pesan, pesanan, dan status
     * transaksi tidak tersentuh. Riwayat email yang sudah terkirim tidak
     * dapat dipulihkan setelah ini.
     */
    public function bersihkan(): void
    {
        $this->wajibKonfirmasiHapus();
        $this->authorize('hapusData', User::class);

        $jumlah = EmailLog::query()->delete();

        $this->resetPage();

        session()->flash('pesan-admin', $jumlah.' email log entries cleared.');
    }

    public function render(): View
    {
        $daftar = EmailLog::query()
            ->with('order')
            ->when($this->status !== 'semua', fn ($q) => $q->where('status', $this->status))
            ->when($this->jenis !== 'semua', fn ($q) => $q->where('jenis', $this->jenis))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $jenisList = EmailLog::query()
            ->select('jenis')
            ->distinct()
            ->orderBy('jenis')
            ->pluck('jenis');

        $ringkas = [
            'gagal' => EmailLog::query()->where('status', EmailLog::STATUS_GAGAL)->count(),
            'gagal_7' => EmailLog::query()
                ->where('status', EmailLog::STATUS_GAGAL)
                ->where('created_at', '>=', now()->subDays(7))
                ->count(),
            'terkirim' => EmailLog::query()->where('status', EmailLog::STATUS_TERKIRIM)->count(),
        ];

        return view('livewire.admin.log-email', [
            'daftar' => $daftar,
            'jenisList' => $jenisList,
            'ringkas' => $ringkas,
        ])->layout('layouts.admin', ['judul' => 'Email Log', 'bagian' => __('site.admin.nav.sistem')]);
    }
}
