<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Peran panel yang dapat diatur dari halaman Pengguna & Peran.
 *
 * Empat peran bawaan (customer, sales, admin, super_admin) dibuat oleh
 * migrasi. Peran tambahan dapat dibuat Super Admin dari panel; isinya hanya
 * daftar izin, sehingga aturan otorisasi tetap ditegakkan di server lewat
 * KebijakanPanel.
 */
class Role extends Model
{
    /** Daftar izin panel beserta labelnya untuk antarmuka. */
    public const IZIN = [
        'sales' => 'Process orders, customers, replies',
        'katalog' => 'Manage products, categories, coupons, couriers',
        'konten' => 'Manage site content (hero, gallery, FAQ)',
        'situs' => 'Site settings & payment credentials',
        'blokir' => 'Unblock IP addresses',
        'akun' => 'Manage users & roles',
    ];

    protected $fillable = ['slug', 'name', 'permissions', 'is_system'];

    /** @var array<string, self>|null */
    private static ?array $cache = null;

    protected function casts(): array
    {
        return ['permissions' => 'array', 'is_system' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::lupakanCache());
        static::deleted(fn () => self::lupakanCache());
    }

    public static function lupakanCache(): void
    {
        self::$cache = null;
    }

    /** @return array<string, self> */
    private static function bawaan(): array
    {
        $mentah = [
            ['customer', 'Customer', []],
            ['sales', 'Sales', ['sales']],
            ['admin', 'Admin', ['sales', 'katalog', 'konten']],
            ['super_admin', 'Super Admin', ['sales', 'katalog', 'konten', 'situs', 'blokir', 'akun']],
        ];

        $hasil = [];
        foreach ($mentah as [$slug, $name, $izins]) {
            $hasil[$slug] = new self([
                'slug' => $slug, 'name' => $name, 'permissions' => $izins, 'is_system' => true,
            ]);
        }

        return $hasil;
    }

    /** @return array<string, self> */
    public static function semua(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        try {
            $rows = self::query()->orderBy('id')->get()->keyBy('slug')->all();
        } catch (\Throwable) {
            $rows = [];
        }

        return self::$cache = ($rows === [] ? self::bawaan() : $rows);
    }

    public static function cari(?string $slug): ?self
    {
        return self::semua()[$slug ?? ''] ?? null;
    }

    /** @return array<int, self> */
    public static function urut(): array
    {
        return array_values(self::semua());
    }

    /** Peran yang boleh masuk panel (selain Customer). @return array<int, self> */
    public static function panel(): array
    {
        return array_values(array_filter(self::semua(), fn (self $r): bool => $r->bisaMasukPanel()));
    }

    /** @return array<int, string> */
    public static function slugSemua(): array
    {
        return array_keys(self::semua());
    }

    /** Alias agar `$role->value` tetap bekerja seperti enum lama. */
    public function getValueAttribute(): string
    {
        return (string) $this->slug;
    }

    public function adalah(string $slug): bool
    {
        return $this->slug === $slug;
    }

    public function label(): string
    {
        return (string) ($this->name ?: ucfirst(str_replace('_', ' ', (string) $this->slug)));
    }

    public function punya(string $izin): bool
    {
        return in_array($izin, (array) ($this->permissions ?? []), true);
    }

    /**
     * Apakah peran ini memuat seluruh izin peran lain.
     *
     * Dipakai untuk mencegah delegasi menaikkan hak: pengelola akun tidak
     * boleh memberi peran yang izinnya lebih luas daripada miliknya, atau
     * mengubah akun yang izinnya lebih tinggi.
     */
    public function mencakup(Role $lain): bool
    {
        return array_diff(
            array_values((array) ($lain->permissions ?? [])),
            array_values((array) ($this->permissions ?? [])),
        ) === [];
    }

    public function bisaMasukPanel(): bool
    {
        return $this->slug !== 'customer' && ! empty($this->permissions);
    }

    public function bisaKelolaKatalog(): bool
    {
        return $this->punya('katalog');
    }

    public function bisaKelolaKonten(): bool
    {
        return $this->punya('konten');
    }

    /** Izin yang dahulu hanya dimiliki Super Admin (pengaturan situs). */
    public function bisaUbahKredensial(): bool
    {
        return $this->punya('situs');
    }
}
