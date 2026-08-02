<?php

namespace App\Support;

final class MakeupServiceOptions
{
    public const PRICING_PER_PERSON = 'per_person';

    public const PRICING_PER_SESSION = 'per_session';

    public const LOCATION_SALON = 'salon';

    public const LOCATION_CUSTOMER = 'customer_location';

    public static function pricingTypes(): array
    {
        return [
            self::PRICING_PER_PERSON => 'Per Orang',
            self::PRICING_PER_SESSION => 'Per Sesi',
        ];
    }

    public static function locationTypes(): array
    {
        return [
            self::LOCATION_SALON => 'Datang ke Salon',
            self::LOCATION_CUSTOMER => 'Rias di Lokasi Customer',
        ];
    }

    public static function canonicalPricingType(mixed $value): string
    {
        return array_key_exists((string) $value, self::pricingTypes())
            ? (string) $value
            : self::PRICING_PER_PERSON;
    }

    public static function canonicalLocationType(mixed $value): string
    {
        return array_key_exists((string) $value, self::locationTypes())
            ? (string) $value
            : self::LOCATION_SALON;
    }

    public static function pricingLabel(mixed $value): string
    {
        return self::pricingTypes()[self::canonicalPricingType($value)];
    }

    public static function pricingSuffix(mixed $value): string
    {
        return self::canonicalPricingType($value) === self::PRICING_PER_SESSION
            ? '/sesi'
            : '/orang';
    }

    public static function locationLabel(mixed $value): string
    {
        return self::locationTypes()[self::canonicalLocationType($value)];
    }
}
