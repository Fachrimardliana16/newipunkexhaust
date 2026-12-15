<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/**
 * Pisahkan kredensial PayPal sandbox dan live, lalu aktifkan PayPal.
 *
 * Sebelumnya hanya ada satu pasang kunci (`paypal_client_id` dan
 * `paypal_client_secret`), sehingga berpindah sandbox ↔ live menuntut admin
 * menimpa kredensial. Sekarang keduanya disimpan berdampingan dan gateway
 * memilih pasangan sesuai `paypal_mode`.
 *
 * Nilai lama dipindahkan ke pasangan yang sesuai mode aktif. Baris lama tetap
 * dibiarkan sebagai cadangan; definisinya sudah tidak tampil di panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        $baru = [
            'paypal_client_id_sandbox' => ['PayPal Sandbox Client ID', true],
            'paypal_client_secret_sandbox' => ['PayPal Sandbox Client Secret', true],
            'paypal_webhook_id_sandbox' => ['PayPal Sandbox Webhook ID', false],
            'paypal_client_id_live' => ['PayPal Live Client ID', true],
            'paypal_client_secret_live' => ['PayPal Live Client Secret', true],
            'paypal_webhook_id_live' => ['PayPal Live Webhook ID', false],
        ];

        foreach ($baru as $key => [$label, $encrypted]) {
            $setting = Setting::query()->firstOrNew(['key' => $key]);

            if (! $setting->exists) {
                $setting->fill([
                    'key' => $key,
                    'group_name' => 'payment',
                    'type' => 'text',
                    'label' => $label,
                    'options_json' => null,
                    'is_encrypted' => $encrypted,
                    'is_public' => false,
                ]);
                $setting->save();
            }
        }

        $mode = (string) (Setting::query()->where('key', 'paypal_mode')->first()?->value ?: 'sandbox');
        $mode = $mode === 'live' ? 'live' : 'sandbox';

        $pindahkan = [
            'paypal_client_id' => "paypal_client_id_{$mode}",
            'paypal_client_secret' => "paypal_client_secret_{$mode}",
            'paypal_webhook_id' => "paypal_webhook_id_{$mode}",
        ];

        foreach ($pindahkan as $lama => $tujuan) {
            $nilaiLama = Setting::query()->where('key', $lama)->first()?->value;
            $barisTujuan = Setting::query()->where('key', $tujuan)->first();

            if ($barisTujuan !== null && blank($barisTujuan->value) && filled($nilaiLama)) {
                $barisTujuan->value = $nilaiLama;
                $barisTujuan->save();
            }
        }

        // PayPal dijadikan metode aktif. Transfer manual tetap dapat dipilih
        // kembali lewat Payment mode bila diinginkan.
        $paymentMode = Setting::query()->firstOrNew(['key' => 'payment_mode']);

        if (! $paymentMode->exists) {
            $paymentMode->fill([
                'key' => 'payment_mode',
                'group_name' => 'payment',
                'type' => 'select',
                'label' => 'Payment mode',
                'options_json' => ['paypal', 'manual', 'both'],
                'is_encrypted' => false,
                'is_public' => false,
            ]);
        }

        $paymentMode->value = 'paypal';
        $paymentMode->save();
    }

    public function down(): void
    {
        // Tidak dikembalikan: kredensial lama tetap ada di basis data.
    }
};
