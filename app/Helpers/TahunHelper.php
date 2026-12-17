<?php

namespace App\Helpers;

use App\Models\MasterShs;
use App\Models\NotaDinas;
use App\Models\Sppd;
use App\Models\Spt;
use App\Models\SubKegiatan;
use Illuminate\Support\Collection;

class TahunHelper
{
    public const SESSION_KEY = 'active_tahun_anggaran';
    public const CUSTOM_YEARS_FILE = 'custom_tahun_anggaran.json';

    /**
     * Ambil tahun anggaran aktif dari session (default tahun berjalan).
     * Mengembalikan string tahun (misal '2026') atau 'all'.
     */
    public static function activeYear(): string
    {
        $val = session(self::SESSION_KEY);

        if ($val === 'all') {
            return 'all';
        }

        if (is_numeric($val) && (int) $val >= 2020 && (int) $val <= 2099) {
            return (string) (int) $val;
        }

        return (string) date('Y');
    }

    /**
     * Apakah filter tahun saat ini menampilkan semua tahun.
     */
    public static function isAll(): bool
    {
        return self::activeYear() === 'all';
    }

    /**
     * Ambil tahun anggaran aktif sebagai integer (fallback tahun berjalan jika 'all').
     */
    public static function activeYearInt(): int
    {
        if (self::isAll()) {
            return (int) date('Y');
        }

        return (int) self::activeYear();
    }

    /**
     * Simpan tahun anggaran aktif ke session.
     */
    public static function setActiveYear(string $tahun): void
    {
        if ($tahun === 'all') {
            session([self::SESSION_KEY => 'all']);
            return;
        }

        $intVal = (int) $tahun;
        if ($intVal >= 2020 && $intVal <= 2099) {
            session([self::SESSION_KEY => (string) $intVal]);
        }
    }

    /**
     * Ambil daftar tahun custom yang pernah ditambahkan user.
     */
    public static function customYears(): array
    {
        $years = [];
        try {
            $path = storage_path('app/' . self::CUSTOM_YEARS_FILE);
            if (is_file($path)) {
                $decoded = json_decode((string) file_get_contents($path), true);
                if (is_array($decoded)) {
                    $years = $decoded;
                }
            }
        } catch (\Throwable $e) {
            // Abaikan error baca storage
        }

        $sessionYears = session('custom_tahun_anggaran_list', []);
        if (is_array($sessionYears)) {
            $years = array_merge($years, $sessionYears);
        }

        return collect($years)
            ->filter(fn($y) => is_numeric($y) && (int) $y >= 2020 && (int) $y <= 2099)
            ->map(fn($y) => (int) $y)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Daftar tahun yang benar-benar memiliki data di database.
     */
    public static function yearsWithData(): array
    {
        $years = collect();

        try {
            $years = $years
                ->merge(SubKegiatan::whereNotNull('tahun_anggaran')->distinct()->pluck('tahun_anggaran'))
                ->merge(Spt::whereNotNull('tahun_anggaran')->distinct()->pluck('tahun_anggaran'))
                ->merge(MasterShs::whereNotNull('tahun_anggaran')->distinct()->pluck('tahun_anggaran'))
                ->merge(NotaDinas::whereNotNull('tanggal_mulai')->selectRaw('YEAR(tanggal_mulai) as yr')->distinct()->pluck('yr'))
                ->merge(NotaDinas::whereNotNull('tanggal')->selectRaw('YEAR(tanggal) as yr')->distinct()->pluck('yr'))
                ->merge(Sppd::whereNotNull('tanggal_sppd')->selectRaw('YEAR(tanggal_sppd) as yr')->distinct()->pluck('yr'));
        } catch (\Throwable $e) {
            // Abaikan jika tabel belum tersedia (misal saat migrasi awal)
        }

        return $years
            ->filter(fn($y) => is_numeric($y) && (int) $y >= 2020 && (int) $y <= 2099)
            ->map(fn($y) => (int) $y)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Simpan daftar tahun custom ke session & storage.
     */
    protected static function persistCustomYears(array $years): void
    {
        $normalized = collect($years)
            ->filter(fn($y) => is_numeric($y) && (int) $y >= 2020 && (int) $y <= 2099)
            ->map(fn($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        session(['custom_tahun_anggaran_list' => $normalized]);

        try {
            $path = storage_path('app/' . self::CUSTOM_YEARS_FILE);
            $dir = dirname($path);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            @file_put_contents($path, json_encode($normalized));
        } catch (\Throwable $e) {
            // Fallback ke session saja jika storage tidak writable
        }
    }

    /**
     * Daftarkan tahun anggaran baru agar muncul permanen di dropdown Top Bar.
     */
    public static function registerYear(int $year): void
    {
        if ($year < 2020 || $year > 2099) {
            return;
        }

        $years = self::customYears();
        $years[] = $year;
        self::persistCustomYears($years);
    }

    /**
     * Hapus tahun custom dari daftar apabila belum memiliki data di database.
     *
     * @return array{ok: bool, message: string}
     */
    public static function removeYear(int $year): array
    {
        $currentYear = (int) date('Y');
        $defaultYears = range($currentYear - 1, $currentYear + 1);

        if (in_array($year, $defaultYears, true)) {
            return [
                'ok' => false,
                'message' => "Tahun {$year} adalah rentang bawaan sistem sehingga tidak dapat dihapus.",
            ];
        }

        if (in_array($year, self::yearsWithData(), true)) {
            return [
                'ok' => false,
                'message' => "Tahun {$year} masih memiliki data di database. Hapus data terkait terlebih dahulu.",
            ];
        }

        $remaining = collect(self::customYears())
            ->reject(fn($y) => (int) $y === $year)
            ->values()
            ->all();

        self::persistCustomYears($remaining);

        if (self::activeYear() === (string) $year) {
            self::setActiveYear((string) $currentYear);
        }

        return [
            'ok' => true,
            'message' => "Tahun anggaran {$year} berhasil dihapus dari daftar.",
        ];
    }

    /**
     * Tentukan tahun sumber Master SHS yang berlaku untuk tahun target.
     * Jika tahun target belum memiliki data Master SHS, fallback ke tahun SHS terbaru yang tersedia.
     */
    public static function resolveShsSourceYear(?int $targetYear = null, bool $activeOnly = true): ?int
    {
        $targetYear = $targetYear ?? self::activeYearInt();

        $baseQuery = fn() => MasterShs::query()->when($activeOnly, fn($q) => $q->where('is_active', true));

        if ($baseQuery()->where('tahun_anggaran', $targetYear)->exists()) {
            return $targetYear;
        }

        $fallbackPrior = $baseQuery()
            ->where('tahun_anggaran', '<=', $targetYear)
            ->max('tahun_anggaran');

        if ($fallbackPrior) {
            return (int) $fallbackPrior;
        }

        $latestAny = $baseQuery()->max('tahun_anggaran');

        return $latestAny ? (int) $latestAny : null;
    }

    /**
     * Daftar tahun yang tersedia dari seluruh modul + tahun sekitar sekarang.
     */
    public static function availableYears(): Collection
    {
        $currentYear = (int) date('Y');
        $years = collect(range($currentYear - 1, $currentYear + 1))
            ->merge(self::customYears())
            ->merge(self::yearsWithData());

        if (!self::isAll()) {
            $years->push(self::activeYearInt());
        }

        return $years
            ->filter(fn($y) => is_numeric($y) && (int) $y >= 2020 && (int) $y <= 2099)
            ->map(fn($y) => (int) $y)
            ->unique()
            ->sortDesc()
            ->values();
    }

    /**
     * Filter query NotaDinas berdasarkan tahun aktif (atau parameter tahun).
     */
    public static function filterNotaDinas($query, ?string $tahun = null)
    {
        $tahun = $tahun ?? self::activeYear();
        if ($tahun === 'all') {
            return $query;
        }

        $yr = (int) $tahun;
        return $query->whereRaw('YEAR(COALESCE(nota_dinas.tanggal_mulai, nota_dinas.tanggal)) = ?', [$yr]);
    }

    /**
     * Filter query Spt berdasarkan tahun aktif.
     */
    public static function filterSpt($query, ?string $tahun = null)
    {
        $tahun = $tahun ?? self::activeYear();
        if ($tahun === 'all') {
            return $query;
        }

        $yr = (int) $tahun;
        return $query->where(function ($q) use ($yr) {
            $q->where('spts.tahun_anggaran', $yr)
              ->orWhere(function ($oq) use ($yr) {
                  $oq->whereNull('spts.tahun_anggaran')
                     ->where(function ($dq) use ($yr) {
                         $dq->whereRaw('YEAR(spts.tanggal_mulai) = ?', [$yr])
                            ->orWhereHas('notaDinas', fn($nq) => $nq->whereRaw('YEAR(COALESCE(tanggal_mulai, tanggal)) = ?', [$yr]));
                     });
              });
        });
    }

    /**
     * Filter query Sppd berdasarkan tahun aktif.
     */
    public static function filterSppd($query, ?string $tahun = null)
    {
        $tahun = $tahun ?? self::activeYear();
        if ($tahun === 'all') {
            return $query;
        }

        $yr = (int) $tahun;
        return $query->where(function ($q) use ($yr) {
            $q->whereHas('spt', fn($sq) => $sq->where('tahun_anggaran', $yr))
              ->orWhere(function ($oq) use ($yr) {
                  $oq->whereDoesntHave('spt')
                     ->whereHas('notaDinas', fn($nq) => $nq->whereRaw('YEAR(COALESCE(tanggal_mulai, tanggal)) = ?', [$yr]));
              })
              ->orWhere(function ($oq) use ($yr) {
                  $oq->whereDoesntHave('spt')
                     ->whereDoesntHave('notaDinas')
                     ->whereRaw('YEAR(COALESCE(sppds.tanggal_mulai, sppds.tanggal_sppd)) = ?', [$yr]);
              });
        });
    }
}
