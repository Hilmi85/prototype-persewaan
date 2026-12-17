<?php

namespace App\Support;

use Illuminate\Support\Str;

final class RentalOptions
{
    public static function jenisAcara(): array
    {
        return config('rental.jenis_acara', []);
    }

    public static function kategoriAdat(): array
    {
        return config('rental.kategori_adat', []);
    }

    public static function kategoriAdatRelevantEvents(): array
    {
        return config('rental.kategori_adat_relevant_for', []);
    }

    public static function usesKategoriAdat(mixed $jenisAcara): bool
    {
        $jenisAcara = self::canonicalJenisAcara($jenisAcara, true);

        return $jenisAcara !== null
            && in_array($jenisAcara, self::kategoriAdatRelevantEvents(), true);
    }

    public static function genderRelevantEvents(): array
    {
        return config('rental.gender_relevant_for', []);
    }

    public static function usesGender(mixed $jenisAcara): bool
    {
        $jenisAcara = self::canonicalJenisAcara($jenisAcara, true);

        return $jenisAcara !== null
            && in_array($jenisAcara, self::genderRelevantEvents(), true);
    }

    public static function butuhRiasRelevantEvents(): array
    {
        return config('rental.butuh_rias_relevant_for', []);
    }

    public static function usesButuhRias(mixed $jenisAcara): bool
    {
        $jenisAcara = self::canonicalJenisAcara($jenisAcara, true);

        return $jenisAcara !== null
            && in_array($jenisAcara, self::butuhRiasRelevantEvents(), true);
    }

    public static function gender(): array
    {
        return config('rental.gender', []);
    }

    public static function budget(): array
    {
        return config('rental.budget', []);
    }

    public static function packageCategories(): array
    {
        return config('rental.package_categories', []);
    }

    public static function canonicalJenisAcara(mixed $value, bool $nullable = false): ?string
    {
        return self::canonicalEnum(
            $value,
            self::jenisAcara(),
            [
                'wedding' => 'Pernikahan',
                'nikah' => 'Pernikahan',
                'graduation' => 'Wisuda',
                'engagement' => 'Lamaran',
                'party' => 'Pesta',
                'photoshoot' => 'Pemotretan',
                'photo shoot' => 'Pemotretan',
                'foto' => 'Pemotretan',
                'acara adat' => 'Lainnya',
                'acara sekolah' => 'Lainnya',
                'karnaval' => 'Lainnya',
                'fashion show' => 'Lainnya',
                'pentas seni' => 'Lainnya',
                'other' => 'Lainnya',
            ],
            $nullable
        );
    }

    public static function canonicalKategoriAdat(mixed $value, bool $nullable = false): ?string
    {
        return self::canonicalEnum(
            $value,
            self::kategoriAdat(),
            [
                'none' => 'Tidak Ada',
                'tanpa adat' => 'Tidak Ada',
                'tidak ada adat' => 'Tidak Ada',
                'modern' => 'Tidak Ada',
                'wedding' => 'Lainnya',
                'karnaval' => 'Lainnya',
                'wisuda' => 'Lainnya',
                'other' => 'Lainnya',
            ],
            $nullable
        );
    }

    public static function canonicalGender(mixed $value, bool $nullable = false): ?string
    {
        return self::canonicalEnum(
            $value,
            self::gender(),
            [
                'wanita' => 'Perempuan',
                'female' => 'Perempuan',
                'putri' => 'Perempuan',
                'pria' => 'Laki-laki',
                'male' => 'Laki-laki',
                'putra' => 'Laki-laki',
                'unisex' => 'Tidak Ditentukan',
                'couple' => 'Tidak Ditentukan',
                'anak' => 'Tidak Ditentukan',
                'tidak ditentukan' => 'Tidak Ditentukan',
                'unspecified' => 'Tidak Ditentukan',
            ],
            $nullable
        );
    }

    public static function canonicalBudget(mixed $value, bool $nullable = false): ?string
    {
        return self::canonicalEnum(
            $value,
            self::budget(),
            [
                'hemat' => 'Rendah',
                'low' => 'Rendah',
                'sedang' => 'Menengah',
                'medium' => 'Menengah',
                'premium' => 'Tinggi',
                'high' => 'Tinggi',
                'lainnya' => 'Custom',
            ],
            $nullable
        );
    }

    public static function canonicalBoolean(mixed $value, bool $nullable = false): ?bool
    {
        if (($value === null || $value === '') && $nullable) {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (int) $value === 1;
        }

        $key = self::key($value);

        if (in_array($key, ['1', 'true', 'ya', 'yes', 'y'], true)) {
            return true;
        }

        if (in_array($key, ['0', 'false', 'tidak', 'no', 'n'], true)) {
            return false;
        }

        // Nilai asing tidak boleh diam-diam dianggap "Tidak".
        return null;
    }

    public static function normalizeRecommendationInput(array $input): array
    {
        $jenisAcara = self::canonicalJenisAcara(
            $input['jenis_acara'] ?? $input['jenisAcara'] ?? null
        );

        $kategoriAdat = self::canonicalKategoriAdat(
            $input['kategori_adat'] ?? $input['kategoriAdat'] ?? null
        );
        $gender = self::canonicalGender(
            $input['gender'] ?? null
        );
        $butuhRias = self::canonicalBoolean(
            $input['butuh_rias'] ?? $input['butuhRias'] ?? null
        );

        return [
            'jenis_acara' => $jenisAcara,
            'kategori_adat' => $kategoriAdat,
            'gender' => $gender,
            'butuh_rias' => $butuhRias,
            'budget' => self::canonicalBudget(
                $input['budget'] ?? null
            ),
        ];
    }

    public static function nullableText(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = preg_replace('/\s+/u', ' ', trim((string) $value));

        return $value === '' ? null : $value;
    }

    public static function key(mixed $value): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        $value = Str::lower(trim((string) $value));

        return preg_replace('/\s+/u', ' ', $value) ?? $value;
    }

    private static function canonicalEnum(
        mixed $value,
        array $allowed,
        array $aliases,
        bool $nullable
    ): ?string {
        if (($value === null || $value === '') && $nullable) {
            return null;
        }

        $key = self::key($value);

        if ($key === '') {
            return null;
        }

        foreach ($allowed as $option) {
            if (self::key($option) === $key) {
                return $option;
            }
        }

        if (isset($aliases[$key])) {
            return $aliases[$key];
        }

        /*
         * Nilai yang tidak dikenal tidak dipaksa menjadi enum valid.
         * Request validation akan menolaknya dengan pesan yang jelas.
         */
        return self::nullableText($value);
    }
}
