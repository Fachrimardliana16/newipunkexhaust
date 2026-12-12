<?php

namespace App\Services\Gambar;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Pemrosesan gambar unggahan (PRD Bagian 14.2).
 *
 * Seluruh jalur memakai GD, karena ekstensi Imagick tidak tersedia di lingkungan
 * ini. Berkas didekode ulang, bukan disalin, sehingga metadata EXIF termasuk
 * koordinat GPS tidak pernah ikut tersimpan.
 */
class PengecilGambar
{
    /**
     * @return array{paths: array<string,string>, width:int, height:int, byte_size:int, hash:string}
     */
    public function proses(string $berkasAsal, string $folder, string $namaDasar, ?int $lebarMaks = null, ?int $kualitas = null): array
    {
        $this->pastikanGd();

        $lebarMaks ??= 1600;
        $kualitas ??= (int) config('iksan.uploads.webp_quality', 82);

        $sumber = $this->buka($berkasAsal);

        try {
            // Orientasi EXIF diterapkan sebelum metadata dibuang. Tanpa langkah
            // ini, foto dari ponsel tampil miring.
            $sumber = $this->terapkanOrientasi($sumber, $berkasAsal);

            $asliL = imagesx($sumber);
            $asliT = imagesy($sumber);

            $skala = min(1.0, $lebarMaks / max(1, $asliL));
            $lebar = max(1, (int) round($asliL * $skala));
            $tinggi = max(1, (int) round($asliT * $skala));

            $kanvas = $this->kanvasTransparan($lebar, $tinggi);
            imagecopyresampled($kanvas, $sumber, 0, 0, 0, 0, $lebar, $tinggi, $asliL, $asliT);

            // Turunan dibuat dari kanvas utama, bukan dari berkas asal, supaya
            // tidak ada dekode ulang berkali-kali.
            $turunans = config('iksan.uploads.derivatives');
            $paths = [];

            // Semua turunan dipotong tengah ke ukuran bingkainya. Sebelumnya
            // turunan selain `og` diskalakan ke dalam kanvas lalu diberi latar
            // hitam, dan hasilnya terlihat sebagai "gambar mengecil dengan
            // ruang hitam" di kartu produk yang bingkainya 4:3.
            foreach ($turunans as $nama => [$w, $h]) {
                $isi = $this->potongTengah($kanvas, $w, $h, $kualitas);

                $relatif = trim($folder, '/').'/'.$namaDasar.'-'.$nama.'.webp';
                Storage::disk('public')->put($relatif, $isi);
                $paths[$nama] = $relatif;
            }

            $isiUtama = Storage::disk('public')->get($paths['full']);

            return [
                'paths' => $paths,
                'width' => $lebar,
                'height' => $tinggi,
                'byte_size' => strlen($isiUtama),
                'hash' => hash('sha256', $isiUtama),
            ];
        } finally {
            imagedestroy($sumber);
        }
    }

    /**
     * Kompres satu gambar menjadi WebP tanpa menyimpannya ke disk publik.
     *
     * Dipakai untuk bukti transfer: berkas harus tetap di disk privat, tetapi
     * tidak perlu menyimpan foto asli berukuran besar. Sisi terpanjang dibatasi
     * agar screenshot panjang tidak memenuhi disk.
     */
    public function kompresKeWebp(string $berkasAsal, int $sisiMaks = 2500, ?int $kualitas = null): string
    {
        $this->pastikanGd();

        $kualitas ??= 90;

        $sumber = $this->buka($berkasAsal);

        try {
            $sumber = $this->terapkanOrientasi($sumber, $berkasAsal);

            $asliL = imagesx($sumber);
            $asliT = imagesy($sumber);
            $skala = min(1.0, $sisiMaks / max(1, max($asliL, $asliT)));

            $lebar = max(1, (int) round($asliL * $skala));
            $tinggi = max(1, (int) round($asliT * $skala));

            $kanvas = $this->kanvasTransparan($lebar, $tinggi);
            imagecopyresampled($kanvas, $sumber, 0, 0, 0, 0, $lebar, $tinggi, $asliL, $asliT);

            $isi = $this->keWebp($kanvas, $kualitas);
            imagedestroy($kanvas);

            return $isi;
        } finally {
            imagedestroy($sumber);
        }
    }

    /**
     * Proses foto produk tanpa memotong orientasinya.
     *
     * Kartu katalog memakai bingkai persegi, tetapi gambar tidak boleh
     * dipotong persegi saat disimpan: foto portrait dan landscape harus tetap
     * utuh. Turunan di sini diskalakan menurut lebar, bukan dipotong ke 4:3;
     * bingkai persegi di halaman menampilkannya dengan object-contain.
     *
     * @return array{paths: array<string,string>, width:int, height:int, byte_size:int, hash:string}
     */
    public function prosesProduk(string $berkasAsal, string $folder, string $namaDasar, ?int $kualitas = null): array
    {
        $this->pastikanGd();

        $kualitas ??= (int) config('iksan.uploads.webp_quality', 82);

        $sumber = $this->buka($berkasAsal);

        try {
            $sumber = $this->terapkanOrientasi($sumber, $berkasAsal);

            $asliL = imagesx($sumber);
            $asliT = imagesy($sumber);

            $batas = [
                'thumb' => 320,
                'card' => 640,
                'full' => 1600,
            ];

            $paths = [];
            $dimensi = [];

            foreach ($batas as $nama => $lebarMaks) {
                $skala = min(1.0, $lebarMaks / max(1, $asliL));
                $lebar = max(1, (int) round($asliL * $skala));
                $tinggi = max(1, (int) round($asliT * $skala));

                $kanvas = $this->kanvasTransparan($lebar, $tinggi);
                imagecopyresampled($kanvas, $sumber, 0, 0, 0, 0, $lebar, $tinggi, $asliL, $asliT);

                $isi = $this->keWebp($kanvas, $kualitas);
                imagedestroy($kanvas);

                $relatif = trim($folder, '/').'/'.$namaDasar.'-'.$nama.'.webp';
                Storage::disk('public')->put($relatif, $isi);

                $paths[$nama] = $relatif;
                $dimensi[$nama] = [$lebar, $tinggi];
            }

            // OG tetap dipotong ke 1200x630 karena ukuran itu dipakai oleh
            // pratinjau tautan sosial, bukan oleh kartu produk.
            $isiOg = $this->potongTengah($sumber, 1200, 630, $kualitas);
            $relatifOg = trim($folder, '/').'/'.$namaDasar.'-og.webp';
            Storage::disk('public')->put($relatifOg, $isiOg);
            $paths['og'] = $relatifOg;

            $isiUtama = Storage::disk('public')->get($paths['full']);

            return [
                'paths' => $paths,
                'width' => $dimensi['full'][0],
                'height' => $dimensi['full'][1],
                'byte_size' => strlen($isiUtama),
                'hash' => hash('sha256', $isiUtama),
            ];
        } finally {
            imagedestroy($sumber);
        }
    }

    /**
     * Proses logo atau favicon: pertahankan rasio asli dan transparansi.
     *
     * Logo bukan foto produk. Memotongnya ke bingkai 4:3 membuat wordmark
     * panjang terlihat pendek, dan kanvas RGB tanpa alpha mengubah latar
     * transparan PNG menjadi hitam. Karena itu jalur ini hanya mengecilkan
     * gambar ke dalam batas yang diberikan, tanpa crop, lalu menyimpannya
     * sebagai WebP ber-alpha.
     *
     * @return array{paths: array<string,string>, width:int, height:int, byte_size:int, hash:string}
     */
    public function prosesLogo(
        string $berkasAsal,
        string $folder,
        string $namaDasar,
        ?int $lebarMaks = null,
        ?int $tinggiMaks = null,
        ?int $kualitas = null,
    ): array {
        $this->pastikanGd();

        $lebarMaks ??= 1600;
        $tinggiMaks ??= 800;
        $kualitas ??= (int) config('iksan.uploads.webp_quality', 82);

        $sumber = $this->buka($berkasAsal);

        try {
            $sumber = $this->terapkanOrientasi($sumber, $berkasAsal);

            $asliL = imagesx($sumber);
            $asliT = imagesy($sumber);

            $skala = min(
                1.0,
                $lebarMaks / max(1, $asliL),
                $tinggiMaks / max(1, $asliT),
            );

            $lebar = max(1, (int) round($asliL * $skala));
            $tinggi = max(1, (int) round($asliT * $skala));

            $kanvas = $this->kanvasTransparan($lebar, $tinggi);
            imagecopyresampled($kanvas, $sumber, 0, 0, 0, 0, $lebar, $tinggi, $asliL, $asliT);

            $isi = $this->keWebp($kanvas, $kualitas);
            imagedestroy($kanvas);

            $relatif = trim($folder, '/').'/'.$namaDasar.'-full.webp';
            Storage::disk('public')->put($relatif, $isi);

            return [
                'paths' => ['full' => $relatif],
                'width' => $lebar,
                'height' => $tinggi,
                'byte_size' => strlen($isi),
                'hash' => hash('sha256', $isi),
            ];
        } finally {
            imagedestroy($sumber);
        }
    }

    /**
     * Proses favicon: PNG ber-alpha, tanpa crop.
     *
     * Favicon disimpan sebagai PNG, bukan WebP, karena dukungan WebP untuk
     * ikon tab tidak merata di semua peramban dan sistem operasi. PNG adalah
     * format yang paling aman untuk ikon 16-512 px.
     *
     * @return array{paths: array<string,string>, width:int, height:int, byte_size:int, hash:string}
     */
    public function prosesFavicon(
        string $berkasAsal,
        string $folder,
        string $namaDasar,
        ?int $lebarMaks = null,
    ): array {
        $this->pastikanGd();

        $lebarMaks ??= 512;

        $sumber = $this->buka($berkasAsal);

        try {
            $sumber = $this->terapkanOrientasi($sumber, $berkasAsal);

            $asliL = imagesx($sumber);
            $asliT = imagesy($sumber);

            $skala = min(1.0, $lebarMaks / max(1, $asliL), $lebarMaks / max(1, $asliT));

            $lebar = max(1, (int) round($asliL * $skala));
            $tinggi = max(1, (int) round($asliT * $skala));

            $kanvas = $this->kanvasTransparan($lebar, $tinggi);
            imagecopyresampled($kanvas, $sumber, 0, 0, 0, 0, $lebar, $tinggi, $asliL, $asliT);

            $isi = $this->kePng($kanvas);
            imagedestroy($kanvas);

            $relatif = trim($folder, '/').'/'.$namaDasar.'-full.png';
            Storage::disk('public')->put($relatif, $isi);

            return [
                'paths' => ['full' => $relatif],
                'width' => $lebar,
                'height' => $tinggi,
                'byte_size' => strlen($isi),
                'hash' => hash('sha256', $isi),
            ];
        } finally {
            imagedestroy($sumber);
        }
    }

    private function buka(string $berkas): \GdImage
    {
        $info = @getimagesize($berkas);

        if ($info === false) {
            throw new RuntimeException('Berkas bukan gambar yang dapat dibaca.');
        }

        $img = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($berkas),
            IMAGETYPE_PNG => @imagecreatefrompng($berkas),
            IMAGETYPE_WEBP => @imagecreatefromwebp($berkas),
            IMAGETYPE_AVIF => function_exists('imagecreatefromavif') ? @imagecreatefromavif($berkas) : false,
            default => false,
        };

        if ($img === false) {
            throw new RuntimeException('Format gambar tidak didukung pemroses.');
        }

        return $img;
    }

    private function terapkanOrientasi(\GdImage $img, string $berkas): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }

        $exif = @exif_read_data($berkas);
        $orientasi = $exif['Orientation'] ?? null;

        $hasil = match ($orientasi) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => null,
        };

        if ($hasil === false || $hasil === null) {
            return $img;
        }

        imagedestroy($img);

        return $hasil;
    }

    private function potongTengah(\GdImage $sumber, int $lebar, int $tinggi, int $kualitas): string
    {
        $asliL = imagesx($sumber);
        $asliT = imagesy($sumber);

        $rasioTujuan = $lebar / $tinggi;
        $rasioAsli = $asliL / max(1, $asliT);

        if ($rasioAsli > $rasioTujuan) {
            $potongT = $asliT;
            $potongL = (int) round($asliT * $rasioTujuan);
            $x = (int) (($asliL - $potongL) / 2);
            $y = 0;
        } else {
            $potongL = $asliL;
            $potongT = (int) round($asliL / $rasioTujuan);
            $x = 0;
            $y = (int) (($asliT - $potongT) / 2);
        }

        $kanvas = $this->kanvasTransparan($lebar, $tinggi);
        imagecopyresampled($kanvas, $sumber, 0, 0, $x, $y, $lebar, $tinggi, $potongL, $potongT);

        $isi = $this->keWebp($kanvas, $kualitas);
        imagedestroy($kanvas);

        return $isi;
    }

    /**
     * Kanvas transparan untuk gambar ber-alpha (PNG/WebP).
     *
     * imagecreatetruecolor() mengisi kanvas dengan hitam opak. Tanpa isi
     * transparan dan penyimpanan alpha, setiap piksel yang tidak tertutup
     * sumber (dan seluruh area transparan PNG) tampil sebagai hitam.
     */
    private function kanvasTransparan(int $lebar, int $tinggi): \GdImage
    {
        $kanvas = imagecreatetruecolor($lebar, $tinggi);

        imagealphablending($kanvas, false);
        imagesavealpha($kanvas, true);

        $transparan = imagecolorallocatealpha($kanvas, 0, 0, 0, 127);
        imagefill($kanvas, 0, 0, $transparan);

        return $kanvas;
    }

    private function keWebp(\GdImage $img, int $kualitas): string
    {
        ob_start();
        imagewebp($img, null, $kualitas);
        $isi = (string) ob_get_clean();

        if ($isi === '') {
            throw new RuntimeException('Gagal mengubah gambar ke WebP.');
        }

        return $isi;
    }

    private function kePng(\GdImage $img): string
    {
        ob_start();
        imagepng($img, null, 9);
        $isi = (string) ob_get_clean();

        if ($isi === '') {
            throw new RuntimeException('Gagal mengubah gambar ke PNG.');
        }

        return $isi;
    }

    private function pastikanGd(): void
    {
        if (! function_exists('imagecreatetruecolor') || ! function_exists('imagewebp')) {
            throw new RuntimeException('GD tanpa dukungan WebP tidak dapat memproses gambar.');
        }
    }
}
