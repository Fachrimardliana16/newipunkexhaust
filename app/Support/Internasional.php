<?php

namespace App\Support;

/**
 * Bantuan pengiriman internasional.
 *
 * Situs menagih USD untuk semua pesanan. Kelas ini hanya menyediakan daftar
 * negara tujuan, nama negara untuk label, kode telepon pemandu, dan
 * pemeriksaan dalam/luar negeri. Konversi mata uang tidak lagi dilakukan di
 * sini: harga sudah dikunci dalam dolar di kolom produk.
 */
class Internasional
{
    /**
     * Seluruh kode negara ISO 3166-1 alpha-2 yang dikenal ICU.
     *
     * Daftar kode disimpan ringkas; nama negaranya dibentuk oleh intl pada
     * bahasa Inggris. Daftar pendek 21 negara sebelumnya membuat pembeli dari
     * Jerman, Spanyol, atau Uni Emirat Arab tidak dapat checkout sama sekali.
     */
    private const KODE = 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW';

    /** @var array<string, string>|null */
    private static ?array $negara = null;

    /**
     * Kode negara => nama bahasa Inggris.
     *
     * Dibentuk sekali per proses. Nama mengikuti locale peramban/server lewat
     * intl, bukan daftar terjemahan yang harus diperbarui manual.
     *
     * @return array<string, string>
     */
    public static function negara(): array
    {
        if (self::$negara !== null) {
            return self::$negara;
        }

        $daftar = [];

        foreach (explode(' ', self::KODE) as $kode) {
            $nama = class_exists(\Locale::class)
                ? \Locale::getDisplayRegion('-'.$kode, 'en')
                : '';

            if ($nama !== '' && $nama !== $kode) {
                $daftar[$kode] = $nama;
            }
        }

        asort($daftar, SORT_NATURAL | SORT_FLAG_CASE);

        return self::$negara = $daftar;
    }

    public static function namaNegara(string $kode): string
    {
        return self::negara()[$kode] ?? $kode;
    }

    /**
     * Kode negara yang memakai nomor telepon dengan kode yang biasa dipakai.
     * Dipakai untuk memandu pengisi, bukan untuk menolak nomor: nomor dari
     * negara lain tetap sah.
     *
     * @var array<string, string>
     */
    public const KODE_TELEPON = [
        'ID' => '+62',
        'SG' => '+65',
        'MY' => '+60',
        'TH' => '+66',
        'VN' => '+84',
        'PH' => '+63',
        'CN' => '+86',
        'HK' => '+852',
        'TW' => '+886',
        'JP' => '+81',
        'KR' => '+82',
        'IN' => '+91',
        'AU' => '+61',
        'NZ' => '+64',
        'US' => '+1',
        'CA' => '+1',
        'NL' => '+31',
    ];

    public static function kodeTelepon(string $kode): string
    {
        return self::KODE_TELEPON[$kode] ?? '';
    }

    public static function dalamNegeri(string $kode): bool
    {
        return $kode === 'ID' || $kode === '';
    }
}
