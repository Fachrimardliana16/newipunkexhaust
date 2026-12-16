<?php

namespace App\Http\Controllers;

use App\Support\Pengaturan;
use Illuminate\Http\Response;

/**
 * Logo toko untuk email dalam format PNG transparan.
 *
 * Panel menyimpan logo sebagai WebP. Sebagian klien email belum menangani
 * transparansi WebP sehingga latar transparan tampil hitam. Rute ini menyajikan
 * logo yang sama sebagai PNG dengan latar transparan.
 */
class LogoEmail extends Controller
{
    public function __invoke(): Response
    {
        $toko = Pengaturan::instance();
        $relatif = trim((string) ($toko->teks('site_logo_light') ?: $toko->teks('site_logo_dark')));

        $kandidat = [];

        if ($relatif !== '') {
            $kandidat[] = storage_path('app/public/'.ltrim($relatif, '/'));
        }

        $kandidat[] = public_path('brand/logo-gelap.png');

        foreach ($kandidat as $berkas) {
            if (! is_file($berkas) || ! is_readable($berkas)) {
                continue;
            }

            $data = @file_get_contents($berkas);
            $gambar = $data !== false ? @imagecreatefromstring($data) : false;

            if ($gambar === false) {
                continue;
            }

            if (function_exists('imagepalettetotruecolor') && ! imageistruecolor($gambar)) {
                @imagepalettetotruecolor($gambar);
            }

            $lebar = imagesx($gambar);
            $tinggi = imagesy($gambar);
            $maks = 360;

            if ($lebar > $maks) {
                $baruLebar = $maks;
                $baruTinggi = max(1, (int) round($tinggi * $baruLebar / max(1, $lebar)));
                $kanvas = imagecreatetruecolor($baruLebar, $baruTinggi);
                imagealphablending($kanvas, false);
                imagesavealpha($kanvas, true);
                $transparan = imagecolorallocatealpha($kanvas, 0, 0, 0, 127);
                imagefill($kanvas, 0, 0, $transparan);
                imagecopyresampled($kanvas, $gambar, 0, 0, 0, 0, $baruLebar, $baruTinggi, $lebar, $tinggi);
                $gambar = $kanvas;
            } else {
                imagealphablending($gambar, false);
                imagesavealpha($gambar, true);
            }

            ob_start();
            imagepng($gambar, null, 8);
            $png = (string) ob_get_clean();

            if ($png === '') {
                continue;
            }

            return response($png, 200, [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=86400',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        abort(404);
    }
}
