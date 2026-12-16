<?php

namespace App\Livewire\Front;

use App\Models\Order;
use App\Services\Keamanan\KlienRecaptcha;
use App\Support\PembatasLaju;
use App\Support\Pengaturan;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class TrackOrder extends Component
{
    public string $nomor = '';

    public string $email = '';

    public string $recaptchaToken = '';

    /** @var array<int, array<string, mixed>> */
    public array $hasil = [];

    public ?string $galat = null;

    public function mount(): void
    {
        $kode = request()->query('kode');

        if (is_string($kode) && $kode !== '') {
            $this->nomor = trim($kode);
        }
    }

    public function lacak(): void
    {
        $this->galat = null;
        $this->hasil = [];

        $tunggu = PembatasLaju::terlaluCepat(
            'track_order_aksi',
            (int) config('iksan.rate_limits.track_order')[0],
        );

        if ($tunggu !== null) {
            // Pesan seragam. Halaman ini tidak boleh menjadi alat enumerasi
            // nomor pesanan.
            $this->galat = __('site.order.not_found');

            return;
        }

        PembatasLaju::hit('track_order_aksi', (int) config('iksan.rate_limits.track_order')[1]);

        $this->validate([
            'nomor' => 'required|string|max:40',
            'email' => 'required|email|max:120',
        ], [
            'nomor.required' => 'Order number is required.',
            'email.required' => 'Email is required.',
        ]);

        // Verifikasi reCAPTCHA bila Site Key & Secret Key diisi di Pengaturan.
        $recaptcha = app(KlienRecaptcha::class);

        if ($recaptcha->aktif() && ! $recaptcha->verifikasi($this->recaptchaToken, request()->ip())) {
            $this->recaptchaToken = '';
            $this->galat = 'Please complete the reCAPTCHA verification and try again.';
            $this->dispatch('recaptcha-gagal');

            return;
        }

        $order = Order::query()
            ->where('order_number', trim($this->nomor))
            ->with(['items', 'statusHistory', 'payments'])
            ->first();

        // Email dibandingkan setelah dekripsi, karena kolomnya terenkripsi.
        $cocok = $order !== null
            && mb_strtolower((string) $order->emailPenerima()) === mb_strtolower(trim($this->email));

        if (! $cocok) {
            $this->galat = __('site.order.not_found');

            return;
        }

        $this->hasil = [[
            'nomor' => $order->order_number,
            'status' => $order->status,
            'status_pembayaran' => $order->payment_status,
            'total' => $order->grand_total,
            'dibuat' => $order->created_at,
            'kurir' => $order->shipping_courier,
            'resi' => $order->tracking_number,
            'item' => $order->items->count(),
            'riwayat' => $order->statusHistory->sortBy('created_at')->values()->all(),
            'url' => route('front.order.success', $order),
        ]];
    }

    public function render(): View
    {
        $toko = Pengaturan::instance();

        $recaptcha = app(KlienRecaptcha::class);

        return view('livewire.front.track-order', [
            'recaptchaAktif' => $recaptcha->aktif(),
            'recaptchaSiteKey' => $recaptcha->siteKey(),
        ])
            ->title(__('site.order.track').' · '.$toko->teks('site_name'))
            ->layoutData(['tanpaIndeks' => true]);
    }
}
