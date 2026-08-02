<?php

namespace App\Services;

use App\Models\Bundle;
use App\Models\Item;
use App\Models\ItemVariant;
use App\Support\ItemOptions;
use App\Support\MakeupServiceOptions;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class RentalPricingService
{
    public const ITEM_RENTAL_PERIOD_DAYS = 3;

    /**
     * Satu sumber harga sewa item untuk detail, keranjang, dan checkout.
     *
     * Varian memiliki harga sewa per periode tiga hari. Nama kolom
     * daily_price dipertahankan agar data lama tetap kompatibel. Harga item
     * hanya menjadi fallback untuk layanan atau item lama tanpa varian.
     */
    public function itemUnitPrice(Item $item, ?ItemVariant $variant = null): int
    {
        return max(0, (int) round((float) (
            $variant?->daily_price
                ?? $item->price
                ?? 0
        )));
    }

    public function itemStartingPrice(Item $item): int
    {
        if (ItemOptions::isService($item->item_type)) {
            return $this->itemUnitPrice($item);
        }

        $activeVariantPrices = collect($item->itemVariants ?? [])
            ->filter(fn ($variant) => (bool) $variant->is_active
                && (int) $variant->available_stock > 0)
            ->map(fn ($variant) => $this->itemUnitPrice($item, $variant))
            ->filter(fn (int $price) => $price >= 0);

        return $activeVariantPrices->isNotEmpty()
            ? (int) $activeVariantPrices->min()
            : $this->itemUnitPrice($item);
    }

    public function rentalDays(string $rentalStart, string $rentalEnd): int
    {
        $start = Carbon::parse($rentalStart)->startOfDay();
        $end = Carbon::parse($rentalEnd)->startOfDay();

        return max(1, $start->diffInDays($end) + 1);
    }

    public function rentalPeriodsForDays(int $rentalDays): int
    {
        return max(
            1,
            (int) ceil(
                max(1, $rentalDays) / self::ITEM_RENTAL_PERIOD_DAYS
            )
        );
    }

    public function bundleQuote(
        Bundle $bundle,
        int $quantity,
        string $rentalStart,
        string $rentalEnd
    ): array {
        $quantity = max(1, $quantity);
        $rentalDays = $this->rentalDays($rentalStart, $rentalEnd);
        $includedDays = max(1, (int) ($bundle->rental_duration_days ?: 1));
        $durationUnits = (int) ceil($rentalDays / $includedDays);

        $unitPrice = (int) round((float) $bundle->price);
        $subtotal = $unitPrice * $quantity * $durationUnits;
        $deposit = (int) round((float) $bundle->deposit) * $quantity;
        $additionalFee = 0;
        $deliveryFee = 0;
        $discount = 0;
        $grandTotal = max(
            0,
            $subtotal + $deposit + $additionalFee + $deliveryFee - $discount
        );

        return [
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
            'rental_days' => $rentalDays,
            'included_days' => $includedDays,
            'duration_units' => $durationUnits,
            'subtotal' => $subtotal,
            'tax' => 0,
            'deposit_total' => $deposit,
            'additional_fee' => $additionalFee,
            'delivery_fee' => $deliveryFee,
            'discount_total' => $discount,
            'grand_total' => $grandTotal,
        ];
    }

    public function cartQuote(
        array $cartItems,
        ?string $rentalStart,
        ?string $rentalEnd
    ): array {
        $hasRentalItems = collect($cartItems)->contains(
            fn (array $cartItem) => ! ItemOptions::isService(
                $cartItem['item']->item_type
            )
        );

        if ($hasRentalItems && (! $rentalStart || ! $rentalEnd)) {
            throw ValidationException::withMessages([
                'rental_start' => 'Tanggal sewa wajib dipilih untuk pakaian atau aksesoris.',
            ]);
        }

        $rentalDays = $hasRentalItems
            ? $this->rentalDays($rentalStart, $rentalEnd)
            : 1;
        $rentalPeriods = $hasRentalItems
            ? $this->rentalPeriodsForDays($rentalDays)
            : 1;
        $subtotal = 0;
        $pricedItems = [];

        foreach ($cartItems as $cartItem) {
            $isService = ItemOptions::isService(
                $cartItem['item']->item_type
            );
            $unitPrice = $this->itemUnitPrice(
                $cartItem['item'],
                $isService ? null : ($cartItem['variant'] ?? null)
            );
            $quantity = max(1, (int) ($cartItem['quantity'] ?? 1));
            $pricingType = $isService
                ? MakeupServiceOptions::canonicalPricingType(
                    $cartItem['item']->service_pricing_type
                )
                : null;
            $billableQuantity = $isService
                && $pricingType === MakeupServiceOptions::PRICING_PER_SESSION
                    ? 1
                    : $quantity;
            $lineRentalPeriods = $isService ? 1 : $rentalPeriods;
            $lineTotal = $unitPrice
                * $billableQuantity
                * $lineRentalPeriods;

            $cartItem['price'] = $unitPrice;
            $cartItem['period_price'] = $isService ? null : $unitPrice;
            $cartItem['rental_days'] = $isService ? null : $rentalDays;
            $cartItem['rental_periods'] = $isService
                ? null
                : $rentalPeriods;
            $cartItem['included_days'] = $isService
                ? null
                : self::ITEM_RENTAL_PERIOD_DAYS;
            $cartItem['is_service'] = $isService;
            $cartItem['pricing_type'] = $pricingType;
            $cartItem['billable_quantity'] = $billableQuantity;
            $cartItem['total_price'] = $lineTotal;
            $pricedItems[] = $cartItem;
            $subtotal += $lineTotal;
        }

        return [
            'items' => $pricedItems,
            'rental_days' => $rentalDays,
            'rental_periods' => $rentalPeriods,
            'included_days' => self::ITEM_RENTAL_PERIOD_DAYS,
            'subtotal' => $subtotal,
            'tax' => 0,
            'deposit_total' => 0,
            'additional_fee' => 0,
            'delivery_fee' => 0,
            'discount_total' => 0,
            'grand_total' => $subtotal,
        ];
    }
}
