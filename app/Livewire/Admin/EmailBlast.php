<?php

namespace App\Livewire\Admin;

use App\Jobs\KirimEmailBlast;
use App\Mail\EmailBlast as EmailBlastMail;
use App\Models\Product;
use App\Models\User;
use App\Support\PenerimaBlast;
use App\Support\LogSurel;
use App\Support\Pengaturan;
use App\Support\SurelAman;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Throwable;

/**
 * Email blast ke pembeli lama.
 *
 * Penerima diambil dari pesanan yang sudah dibayar (unik per alamat), bukan
 * semua pengguna terdaftar. Produk boleh dipilih supaya email memuat kartu
 * produk dengan foto, harga, dan tombol menuju halaman produk.
 */
#[Layout('layouts.admin')]
class EmailBlast extends KomponenAdmin
{
    #[Url(as: 'produk', history: true)]
    public string $produk = '';

    public string $subjek = '';

    public string $isi = '';

    public ?string $pesan = null;

    public ?string $galat = null;

    public function mount(): void
    {
        if ($this->produk !== '') {
            $item = Product::query()
                ->where('ulid', $this->produk)
                ->when(ctype_digit($this->produk), fn ($q) => $q->orWhere('id', (int) $this->produk))
                ->first();

            if ($item !== null) {
                $this->produk = (string) $item->id;
                $this->prefill($item);
            } else {
                $this->produk = '';
            }
        }
    }

    public function updatedProduk(mixed $value): void
    {
        if (blank($value)) {
            return;
        }

        $item = Product::query()->find((int) $value);

        if ($item !== null) {
            $this->prefill($item);
        }
    }

    private function prefill(Product $produk): void
    {
        $toko = Pengaturan::instance();
        $nama = $produk->judul();
        $ringkas = $produk->ringkasan() ?: 'Check out our latest product.';

        $this->subjek = 'New from '.$toko->teks('site_name', 'Ipunk Exhaust').': '.$nama;
        $this->isi = "Hi there,\n\n".$ringkas."\n\nWe thought you might be interested in ".$nama
            .". Let us know if you have any questions.";
    }

    public function kirim(): void
    {
        $this->authorize('aturSitus', User::class);

        $this->pesan = null;
        $this->galat = null;

        $this->validate([
            'subjek' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:5000'],
            'produk' => ['nullable', 'string'],
        ]);

        $penerima = PenerimaBlast::email();

        if ($penerima->isEmpty()) {
            $this->galat = 'Belum ada pembeli dengan pesanan lunas untuk dikirimi email.';

            return;
        }

        $produkId = ctype_digit($this->produk) ? (int) $this->produk : null;

        $batch = (string) Str::ulid();

        try {
            foreach ($penerima as $email) {
                KirimEmailBlast::dispatch(
                    $email,
                    trim($this->subjek),
                    trim($this->isi),
                    $produkId,
                    'email-blast:'.$batch.':'.LogSurel::sidik(mb_strtolower($email)),
                );
            }
        } catch (Throwable $e) {
            Log::error('Gagal mengantrekan email blast', ['sebab' => $e->getMessage()]);
            $this->galat = 'Email blast gagal diantrekan. Periksa log aplikasi.';

            return;
        }

        $this->pesan = 'Email blast diantrekan untuk '.$penerima->count().' pembeli.';
    }

    /** Kirim satu salinan uji ke email admin, tanpa mengantre ke pembeli. */
    public function uji(): void
    {
        $this->authorize('aturSitus', User::class);

        $this->pesan = null;
        $this->galat = null;

        $this->validate([
            'subjek' => ['required', 'string', 'max:150'],
            'isi' => ['required', 'string', 'max:5000'],
            'produk' => ['nullable', 'string'],
        ]);

        $tujuan = trim((string) Pengaturan::instance()->teks('admin_email', ''));

        if ($tujuan === '' || ! SurelAman::valid($tujuan)) {
            $tujuan = trim((string) (auth()->user()?->email ?? ''));
        }

        if ($tujuan === '' || ! SurelAman::valid($tujuan)) {
            $this->galat = 'Email admin belum diisi atau tidak valid. Atur di Site Settings → Email.';

            return;
        }

        $produkId = ctype_digit($this->produk) ? (int) $this->produk : null;

        $log = LogSurel::mulai(
            'email-uji:'.(string) Str::uuid(),
            'email_uji',
            $tujuan,
            '[TEST] '.trim($this->subjek),
        );

        try {
            Mail::to($tujuan)->send(new EmailBlastMail('[TEST] '.trim($this->subjek), trim($this->isi), $produkId));
            LogSurel::terkirim($log);
        } catch (Throwable $e) {
            LogSurel::gagal($log, $e);
            Log::error('Email uji blast gagal dikirim', ['sebab' => $e->getMessage()]);
            $this->galat = 'Email uji gagal dikirim. Periksa pengaturan SMTP dan log aplikasi.';

            return;
        }

        $this->pesan = 'Email uji blast dikirim ke '.$tujuan.'.';
    }

    public function render(): View
    {
        $penerima = PenerimaBlast::email();

        return view('livewire.admin.email-blast', [
            'daftarProduk' => Product::query()->terbit()->orderBy('title_id')->get(),
            'jumlahPenerima' => $penerima->count(),
            'contohPenerima' => $penerima->take(8),
        ])->layout('layouts.admin', ['judul' => 'Email Blast', 'bagian' => __('site.admin.nav.penjualan')]);
    }
}
