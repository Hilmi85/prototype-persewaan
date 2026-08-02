<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemVariant;
use App\Services\MakeupServiceAvailabilityService;
use App\Services\RentalAvailabilityService;
use App\Services\RentalPricingService;
use App\Support\ItemOptions;
use App\Support\MakeupServiceOptions;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index()
    {
        [$cartItems, $subtotal, $changed] = $this->buildCartSummary();
        $rentalDates = session('rental_dates');
        $hasRentalItems = collect($cartItems)->contains(
            fn (array $cartItem) => ! $cartItem['is_service']
        );
        $hasServiceItems = collect($cartItems)->contains(
            fn (array $cartItem) => $cartItem['is_service']
        );

        if ($changed) {
            return view('customer.cart', compact(
                'cartItems',
                'subtotal',
                'rentalDates',
                'hasRentalItems',
                'hasServiceItems'
            ))
                ->with('warning', 'Beberapa item keranjang disesuaikan karena stok berubah atau item sudah tidak aktif.');
        }

        return view('customer.cart', compact(
            'cartItems',
            'subtotal',
            'rentalDates',
            'hasRentalItems',
            'hasServiceItems'
        ));
    }

    public function add(
        Request $request,
        Item $item,
        RentalAvailabilityService $availabilityService,
        MakeupServiceAvailabilityService $serviceAvailability
    ) {
        if (! $item->is_active) {
            return back()->with('error', 'Item tidak aktif atau tidak tersedia.');
        }

        if (ItemOptions::isService($item->item_type)) {
            return $this->addMakeupService(
                $request,
                $item,
                $serviceAvailability
            );
        }

        $validated = $request->validate([
            'quantity' => 'nullable|integer|min:1',
            'item_variant_id' => 'nullable|exists:item_variants,id',
            'rental_start' => 'required|date|after_or_equal:today',
            'rental_end' => 'required|date|after_or_equal:rental_start',
        ], [
            'rental_start.required' => 'Tanggal mulai sewa wajib dipilih sebelum menambahkan item ke keranjang.',
            'rental_start.after_or_equal' => 'Tanggal mulai sewa tidak boleh tanggal yang sudah lewat.',
            'rental_end.required' => 'Tanggal selesai sewa wajib dipilih sebelum menambahkan item ke keranjang.',
            'rental_end.after_or_equal' => 'Tanggal selesai sewa tidak boleh sebelum tanggal mulai sewa.',
        ]);

        $quantity = max(1, (int) ($validated['quantity'] ?? 1));
        $variantId = $validated['item_variant_id'] ?? null;
        $rentalStart = Carbon::parse($validated['rental_start'])->toDateString();
        $rentalEnd = Carbon::parse($validated['rental_end'])->toDateString();
        $currentDates = session('rental_dates');

        if ($this->cartContainsRentalItems() && $currentDates) {
            $sameDates = ($currentDates['rental_start'] ?? null) === $rentalStart
                && ($currentDates['rental_end'] ?? null) === $rentalEnd;

            if (! $sameDates) {
                return back()
                    ->withInput()
                    ->with('error', 'Keranjang sudah memakai tanggal sewa '.
                        Carbon::parse($currentDates['rental_start'])->format('d-m-Y').' sampai '.
                        Carbon::parse($currentDates['rental_end'])->format('d-m-Y').
                        '. Jika ingin mengubah tanggal, ubah dari halaman keranjang terlebih dahulu.');
            }
        }

        $activeVariants = $item->itemVariants()
            ->where('is_active', true)
            ->where('available_stock', '>', 0)
            ->get();
        $variant = null;

        if ($activeVariants->count() > 0) {
            if (! $variantId) {
                return back()->withInput()->with('error', 'Silakan pilih varian ukuran/warna terlebih dahulu.');
            }

            $variant = ItemVariant::with('item')
                ->where('item_id', $item->id)
                ->where('is_active', true)
                ->where('available_stock', '>', 0)
                ->find($variantId);

            if (! $variant) {
                return back()->withInput()->with('error', 'Varian yang dipilih tidak tersedia.');
            }

            $cart = session()->get('cart', []);
            $key = $item->id.'-'.$variant->id;
            $newQuantity = (int) ($cart[$key]['quantity'] ?? 0) + $quantity;

            try {
                $availabilityService->ensureAvailable(
                    $variant,
                    $newQuantity,
                    $rentalStart,
                    $rentalEnd,
                    $item->name.' ('.trim(($variant->size ?? '-').($variant->color ? ' / '.$variant->color : '')).')'
                );
            } catch (ValidationException $exception) {
                return back()->withInput()->withErrors($exception->errors());
            }
        } else {
            return back()->withInput()->with(
                'error',
                'Item ini belum memiliki varian/stok tersedia. Silakan hubungi admin.'
            );
        }

        $cart = session()->get('cart', []);
        $key = $item->id.'-'.$variant->id;
        $cart[$key] = [
            'item_id' => $item->id,
            'item_variant_id' => $variant->id,
            'quantity' => (int) ($cart[$key]['quantity'] ?? 0) + $quantity,
        ];

        session()->put('cart', $cart);
        session()->put('rental_dates', [
            'rental_start' => $rentalStart,
            'rental_end' => $rentalEnd,
        ]);

        return redirect()
            ->route('catalog.show', $item)
            ->with('success', 'Item berhasil ditambahkan ke keranjang untuk tanggal sewa '.
                Carbon::parse($rentalStart)->format('d-m-Y').' sampai '.
                Carbon::parse($rentalEnd)->format('d-m-Y').
                '. Anda dapat melanjutkan melihat detail atau membuka keranjang.');
    }

    public function update(
        Request $request,
        string $key,
        RentalAvailabilityService $availabilityService,
        MakeupServiceAvailabilityService $serviceAvailability
    ) {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $cart = session()->get('cart', []);
        $rentalDates = session('rental_dates');

        if (! isset($cart[$key])) {
            return redirect()->route('cart.index')->with('error', 'Item keranjang tidak ditemukan.');
        }

        $cartItem = $cart[$key];
        $item = Item::where('is_active', true)->find($cartItem['item_id'] ?? null);

        if (! $item) {
            unset($cart[$key]);
            session()->put('cart', $cart);

            return redirect()->route('cart.index')->with('error', 'Item sudah tidak tersedia dan dihapus dari keranjang.');
        }

        if (ItemOptions::isService($item->item_type)) {
            try {
                $serviceAvailability->ensureAvailable(
                    $item,
                    (int) $validated['quantity'],
                    (string) ($cartItem['service_date'] ?? ''),
                    (string) ($cartItem['service_time'] ?? '')
                );
            } catch (ValidationException $exception) {
                return redirect()
                    ->route('cart.index')
                    ->withErrors($exception->errors());
            }

            $cart[$key]['quantity'] = (int) $validated['quantity'];
            $cart[$key]['service_people_count'] = (int) $validated['quantity'];
            session()->put('cart', $cart);

            return redirect()
                ->route('cart.index')
                ->with('success', 'Jumlah orang untuk jasa rias berhasil diperbarui.');
        }

        if (! $rentalDates) {
            return redirect()->route('cart.index')->with('error', 'Tanggal sewa belum dipilih. Silakan pilih tanggal sewa terlebih dahulu.');
        }

        if (! empty($cartItem['item_variant_id'])) {
            $variant = ItemVariant::with('item')
                ->where('item_id', $item->id)
                ->where('is_active', true)
                ->find($cartItem['item_variant_id']);

            if (! $variant || $variant->available_stock <= 0) {
                unset($cart[$key]);
                session()->put('cart', $cart);

                return redirect()->route('cart.index')->with('error', 'Varian sudah tidak tersedia dan dihapus dari keranjang.');
            }

            try {
                $availabilityService->ensureAvailable(
                    $variant,
                    (int) $validated['quantity'],
                    $rentalDates['rental_start'],
                    $rentalDates['rental_end'],
                    $item->name.' ('.trim(($variant->size ?? '-').($variant->color ? ' / '.$variant->color : '')).')'
                );
            } catch (ValidationException $e) {
                return redirect()->route('cart.index')->withErrors($e->errors());
            }
        }

        $cart[$key]['quantity'] = $validated['quantity'];
        session()->put('cart', $cart);

        return redirect()->route('cart.index')->with('success', 'Keranjang berhasil diperbarui.');
    }

    public function updateDates(Request $request, RentalAvailabilityService $availabilityService)
    {
        $validated = $request->validate([
            'rental_start' => 'required|date|after_or_equal:today',
            'rental_end' => 'required|date|after_or_equal:rental_start',
        ], [
            'rental_start.required' => 'Tanggal mulai sewa wajib diisi.',
            'rental_start.after_or_equal' => 'Tanggal mulai sewa tidak boleh tanggal yang sudah lewat.',
            'rental_end.required' => 'Tanggal selesai sewa wajib diisi.',
            'rental_end.after_or_equal' => 'Tanggal selesai sewa tidak boleh sebelum tanggal mulai sewa.',
        ]);

        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        $rentalStart = Carbon::parse($validated['rental_start'])->toDateString();
        $rentalEnd = Carbon::parse($validated['rental_end'])->toDateString();

        [$cartItems] = $this->buildCartSummary();

        try {
            foreach ($cartItems as $cartItem) {
                if ($cartItem['is_service'] || ! $cartItem['variant']) {
                    continue;
                }

                $availabilityService->ensureAvailable(
                    $cartItem['variant']->loadMissing('item'),
                    (int) $cartItem['quantity'],
                    $rentalStart,
                    $rentalEnd,
                    $cartItem['item']->name.' ('.trim(($cartItem['variant']->size ?? '-').($cartItem['variant']->color ? ' / '.$cartItem['variant']->color : '')).')'
                );
            }
        } catch (ValidationException $e) {
            return redirect()->route('cart.index')->withErrors($e->errors());
        }

        session()->put('rental_dates', [
            'rental_start' => $rentalStart,
            'rental_end' => $rentalEnd,
        ]);

        return redirect()
            ->route('cart.index')
            ->with('success', 'Tanggal sewa keranjang berhasil diperbarui.');
    }

    public function remove(string $key)
    {
        $cart = session()->get('cart', []);

        if (isset($cart[$key])) {
            unset($cart[$key]);
            session()->put('cart', $cart);
        }

        if (empty($cart)) {
            session()->forget('rental_dates');
        } elseif (! $this->cartContainsRentalItems($cart)) {
            session()->forget('rental_dates');
        }

        return redirect()->route('cart.index')->with('success', 'Item berhasil dihapus dari keranjang.');
    }

    public function clear()
    {
        session()->forget(['cart', 'rental_dates']);

        return redirect()->route('cart.index')->with('success', 'Keranjang berhasil dikosongkan.');
    }

    private function addMakeupService(
        Request $request,
        Item $item,
        MakeupServiceAvailabilityService $serviceAvailability
    ) {
        $validated = $request->validate([
            'service_date' => ['required', 'date', 'after_or_equal:today'],
            'service_time' => ['required', 'date_format:H:i'],
            'service_people_count' => ['required', 'integer', 'min:1', 'max:100'],
            'service_location_type' => [
                'required',
                Rule::in(array_keys(MakeupServiceOptions::locationTypes())),
            ],
            'service_location_address' => [
                Rule::requiredIf(
                    $request->input('service_location_type')
                        === MakeupServiceOptions::LOCATION_CUSTOMER
                ),
                'nullable',
                'string',
                'max:2000',
            ],
            'service_notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'service_date.required' => 'Tanggal rias wajib dipilih.',
            'service_date.after_or_equal' => 'Tanggal rias tidak boleh sudah lewat.',
            'service_time.required' => 'Jam mulai rias wajib dipilih.',
            'service_people_count.required' => 'Jumlah orang yang dirias wajib diisi.',
            'service_location_type.required' => 'Lokasi layanan rias wajib dipilih.',
            'service_location_address.required' => 'Alamat lokasi rias wajib diisi untuk layanan di lokasi customer.',
        ]);

        $date = Carbon::parse($validated['service_date'])->toDateString();
        $time = Carbon::createFromFormat(
            'H:i',
            $validated['service_time']
        )->format('H:i');
        $locationType = MakeupServiceOptions::canonicalLocationType(
            $validated['service_location_type']
        );
        $address = trim((string) (
            $validated['service_location_address'] ?? ''
        )) ?: null;
        $cart = session()->get('cart', []);
        $key = 'service-'.$item->id.'-'.substr(hash('sha256', implode('|', [
            $date,
            $time,
            $locationType,
            $address,
        ])), 0, 16);
        $peopleCount = max(
            1,
            (int) ($cart[$key]['quantity'] ?? 0)
                + (int) $validated['service_people_count']
        );

        try {
            $serviceAvailability->ensureAvailable(
                $item,
                $peopleCount,
                $date,
                $time
            );
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        $cart[$key] = [
            'item_id' => $item->id,
            'item_variant_id' => null,
            'quantity' => $peopleCount,
            'service_date' => $date,
            'service_time' => $time,
            'service_people_count' => $peopleCount,
            'service_location_type' => $locationType,
            'service_location_address' => $address,
            'service_notes' => trim((string) (
                $validated['service_notes'] ?? ''
            )) ?: null,
        ];
        session()->put('cart', $cart);

        return redirect()
            ->route('catalog.show', $item)
            ->with(
                'success',
                'Jadwal rias berhasil ditambahkan untuk '
                    .Carbon::parse($date)->format('d-m-Y').' pukul '
                    .$time.'. Anda tetap dapat melihat detail layanan.'
            );
    }

    private function serviceCartFields(array $entry, int $peopleCount): array
    {
        return [
            'service_date' => $entry['service_date'] ?? null,
            'service_time' => $entry['service_time'] ?? null,
            'service_people_count' => $peopleCount,
            'service_location_type' => MakeupServiceOptions::canonicalLocationType(
                $entry['service_location_type'] ?? null
            ),
            'service_location_address' => trim((string) (
                $entry['service_location_address'] ?? ''
            )) ?: null,
            'service_notes' => trim((string) (
                $entry['service_notes'] ?? ''
            )) ?: null,
        ];
    }

    private function cartContainsRentalItems(?array $cart = null): bool
    {
        $itemIds = collect($cart ?? session('cart', []))
            ->pluck('item_id')
            ->filter()
            ->unique()
            ->values();

        if ($itemIds->isEmpty()) {
            return false;
        }

        return Item::query()
            ->whereIn('id', $itemIds)
            ->whereNotIn('item_type', ItemOptions::serviceDatabaseValues())
            ->exists();
    }

    private function buildCartSummary(): array
    {
        $cart = session()->get('cart', []);
        $rentalDates = session('rental_dates');
        $cleanCart = [];
        $cartItems = [];
        $subtotal = 0;
        $changed = false;
        $availabilityService = app(RentalAvailabilityService::class);
        $serviceAvailability = app(MakeupServiceAvailabilityService::class);
        $pricingService = app(RentalPricingService::class);
        $rentalDays = $rentalDates
            ? $pricingService->rentalDays(
                $rentalDates['rental_start'],
                $rentalDates['rental_end']
            )
            : 1;
        $rentalPeriods = $pricingService->rentalPeriodsForDays(
            $rentalDays
        );

        foreach ($cart as $key => $cartItem) {
            $item = Item::with('category')
                ->where('is_active', true)
                ->find($cartItem['item_id'] ?? null);

            if (! $item) {
                $changed = true;

                continue;
            }

            $variant = null;
            $quantity = max(1, (int) ($cartItem['quantity'] ?? 1));
            $maxQuantity = null;
            $dateAvailableStock = null;
            $isService = ItemOptions::isService($item->item_type);
            $serviceSchedule = null;

            if ($isService) {
                if (empty($cartItem['service_date'])
                    || empty($cartItem['service_time'])) {
                    $changed = true;

                    continue;
                }

                try {
                    $serviceSchedule = $serviceAvailability->availability(
                        $item,
                        $cartItem['service_date'],
                        $cartItem['service_time']
                    );
                } catch (\Throwable) {
                    $changed = true;

                    continue;
                }

                $maxQuantity = (int) $serviceSchedule['available_capacity'];
                if ($maxQuantity <= 0) {
                    $changed = true;

                    continue;
                }

                if ($quantity > $maxQuantity) {
                    $quantity = $maxQuantity;
                    $changed = true;
                }
            }

            if (! $isService && ! empty($cartItem['item_variant_id'])) {
                $variant = ItemVariant::with('item')
                    ->where('item_id', $item->id)
                    ->where('is_active', true)
                    ->find($cartItem['item_variant_id']);

                if (! $variant || $variant->available_stock <= 0) {
                    $changed = true;

                    continue;
                }

                $maxQuantity = (int) $variant->available_stock;

                if ($rentalDates) {
                    try {
                        $availability = $availabilityService->availability(
                            $variant,
                            $rentalDates['rental_start'],
                            $rentalDates['rental_end']
                        );

                        $dateAvailableStock = (int) $availability['available_stock'];
                        $maxQuantity = $dateAvailableStock;
                    } catch (\Throwable $e) {
                        $dateAvailableStock = null;
                    }
                }

                if ($maxQuantity <= 0) {
                    $changed = true;

                    continue;
                }

                if ($quantity > $maxQuantity) {
                    $quantity = $maxQuantity;
                    $changed = true;
                }
            }

            if (! $isService && ! $variant) {
                $changed = true;

                continue;
            }

            $price = $pricingService->itemUnitPrice(
                $item,
                $isService ? null : $variant
            );
            $pricingType = $isService
                ? MakeupServiceOptions::canonicalPricingType(
                    $item->service_pricing_type
                )
                : null;
            $billableQuantity = $isService
                && $pricingType === MakeupServiceOptions::PRICING_PER_SESSION
                    ? 1
                    : $quantity;
            $lineRentalDays = $isService ? null : $rentalDays;
            $lineRentalPeriods = $isService ? null : $rentalPeriods;
            $totalPrice = $price
                * $billableQuantity
                * ($lineRentalPeriods ?? 1);
            $subtotal += $totalPrice;

            $cleanCart[$key] = [
                'item_id' => $item->id,
                'item_variant_id' => $isService ? null : $variant?->id,
                'quantity' => $quantity,
            ];

            if ($isService) {
                $cleanCart[$key] = array_merge(
                    $cleanCart[$key],
                    $this->serviceCartFields($cartItem, $quantity)
                );
            }

            $cartItems[] = [
                'key' => $key,
                'item' => $item,
                'variant' => $variant,
                'quantity' => $quantity,
                'price' => $price,
                'total_price' => $totalPrice,
                'rental_days' => $lineRentalDays,
                'rental_periods' => $lineRentalPeriods,
                'included_days' => $isService
                    ? null
                    : RentalPricingService::ITEM_RENTAL_PERIOD_DAYS,
                'is_service' => $isService,
                'pricing_type' => $pricingType,
                'billable_quantity' => $billableQuantity,
                'service_date' => $cartItem['service_date'] ?? null,
                'service_time' => $cartItem['service_time'] ?? null,
                'service_location_type' => $cartItem['service_location_type'] ?? null,
                'service_location_address' => $cartItem['service_location_address'] ?? null,
                'service_people_count' => $isService ? $quantity : null,
                'service_schedule' => $serviceSchedule,
                'max_quantity' => $maxQuantity,
                'date_available_stock' => $dateAvailableStock,
            ];
        }

        if ($changed) {
            session()->put('cart', $cleanCart);

            if (empty($cleanCart)
                || ! $this->cartContainsRentalItems($cleanCart)) {
                session()->forget('rental_dates');
            }
        }

        return [$cartItems, $subtotal, $changed];
    }
}
