<?php

namespace App\Support;

final class ItemOptions
{
    public const TYPE_CLOTHING = 'pakaian';

    public const TYPE_ACCESSORY = 'aksesoris';

    public const TYPE_MAKEUP_SERVICE = 'jasa_rias';

    public static function types(): array
    {
        return config('rental.item_types', [
            self::TYPE_CLOTHING => 'Pakaian',
            self::TYPE_ACCESSORY => 'Aksesoris',
            self::TYPE_MAKEUP_SERVICE => 'Jasa Rias',
        ]);
    }

    public static function values(): array
    {
        return array_keys(self::types());
    }

    public static function canonicalType(mixed $value, bool $nullable = false): ?string
    {
        if (($value === null || $value === '') && $nullable) {
            return null;
        }

        $key = RentalOptions::key($value);

        $aliases = [
            'pakaian' => self::TYPE_CLOTHING,
            'baju' => self::TYPE_CLOTHING,
            'baju_adat' => self::TYPE_CLOTHING,
            'baju adat' => self::TYPE_CLOTHING,
            'pakaian_adat' => self::TYPE_CLOTHING,
            'pakaian adat' => self::TYPE_CLOTHING,
            'baju_karnaval' => self::TYPE_CLOTHING,
            'baju karnaval' => self::TYPE_CLOTHING,
            'pakaian_karnaval' => self::TYPE_CLOTHING,
            'pakaian karnaval' => self::TYPE_CLOTHING,
            'aksesoris' => self::TYPE_ACCESSORY,
            'aksesori' => self::TYPE_ACCESSORY,
            'accessory' => self::TYPE_ACCESSORY,
            'accessories' => self::TYPE_ACCESSORY,
            'jasa_rias' => self::TYPE_MAKEUP_SERVICE,
            'jasa rias' => self::TYPE_MAKEUP_SERVICE,
            'rias' => self::TYPE_MAKEUP_SERVICE,
            'makeup' => self::TYPE_MAKEUP_SERVICE,
            'make up' => self::TYPE_MAKEUP_SERVICE,
        ];

        if (isset($aliases[$key])) {
            return $aliases[$key];
        }

        foreach (self::values() as $type) {
            if (RentalOptions::key($type) === $key) {
                return $type;
            }
        }

        return RentalOptions::nullableText($value);
    }

    public static function label(mixed $value): string
    {
        $canonical = self::canonicalType($value, true);

        return self::types()[$canonical]
            ?? str($canonical ?: 'item')->replace('_', ' ')->title()->toString();
    }

    public static function icon(mixed $value): string
    {
        return match (self::canonicalType($value, true)) {
            self::TYPE_CLOTHING => 'fa-shirt',
            self::TYPE_ACCESSORY => 'fa-crown',
            self::TYPE_MAKEUP_SERVICE => 'fa-wand-magic-sparkles',
            default => 'fa-box',
        };
    }

    public static function isClothing(mixed $value): bool
    {
        return self::canonicalType($value, true) === self::TYPE_CLOTHING;
    }

    public static function isAccessory(mixed $value): bool
    {
        return self::canonicalType($value, true) === self::TYPE_ACCESSORY;
    }

    public static function isService(mixed $value): bool
    {
        return self::canonicalType($value, true) === self::TYPE_MAKEUP_SERVICE;
    }

    /**
     * Alias lama tetap disertakan agar katalog tidak kosong ketika kode baru
     * sudah terpasang tetapi migration normalisasi belum dijalankan.
     */
    public static function clothingDatabaseValues(): array
    {
        return [self::TYPE_CLOTHING, 'baju_adat'];
    }

    public static function accessoryDatabaseValues(): array
    {
        return [self::TYPE_ACCESSORY];
    }

    public static function serviceDatabaseValues(): array
    {
        return [self::TYPE_MAKEUP_SERVICE];
    }
}
