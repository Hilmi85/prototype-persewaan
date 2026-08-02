<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\ItemVariant;
use App\Models\StockMovement;
use App\Services\RentalAvailabilityService;
use App\Support\AdminTable;
use App\Support\ItemOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ItemVariantController extends Controller
{
    public function index(
        Request $request,
        RentalAvailabilityService $availabilityService
    ) {
        $today = now()->toDateString();
        $search = AdminTable::search($request);
        $status = $request->query('is_active');
        $stockStatus = $request->query('stock_status');

        $summaryVariants = ItemVariant::with('item.category')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $summaryVariants->each(function (ItemVariant $variant) use ($availabilityService, $today) {
            $baseStock = max(0, min((int) $variant->stock, (int) $variant->available_stock));
            $reservedToday = $availabilityService->reservedQuantity($variant, $today, $today);

            $variant->reserved_today = $reservedToday;
            $variant->effective_available_today = max(0, $baseStock - $reservedToday);
        });

        $stockSummary = [
            'total_variants' => $summaryVariants->count(),
            'active_variants' => $summaryVariants->where('is_active', true)->count(),
            'total_stock' => (int) $summaryVariants->sum('stock'),
            'available_stock' => (int) $summaryVariants->sum(fn ($variant) => min((int) $variant->stock, (int) $variant->available_stock)),
            'reserved_today_stock' => (int) $summaryVariants->sum('reserved_today'),
            'available_today_stock' => (int) $summaryVariants->sum('effective_available_today'),
            'held_stock' => (int) $summaryVariants->sum(fn ($variant) => max(0, (int) $variant->stock - (int) $variant->available_stock)),
            'empty_stock' => $summaryVariants->filter(fn ($variant) => (int) $variant->effective_available_today <= 0)->count(),
        ];

        $variants = ItemVariant::query()
            ->with('item.category')
            ->when(
                $search,
                function ($query, string $search): void {
                    $query->where(
                        function ($query) use ($search): void {
                            $query
                                ->where('sku_code', 'like', "%{$search}%")
                                ->orWhere('size', 'like', "%{$search}%")
                                ->orWhere('color', 'like', "%{$search}%")
                                ->orWhereHas(
                                    'item',
                                    fn ($itemQuery) => $itemQuery
                                        ->where('name', 'like', "%{$search}%")
                                );
                        }
                    );
                }
            )
            ->when(
                in_array($status, ['0', '1'], true),
                fn ($query) => $query->where(
                    'is_active',
                    (bool) (int) $status
                )
            )
            ->when(
                $stockStatus === 'available',
                fn ($query) => $query->where(
                    'available_stock',
                    '>',
                    0
                )
            )
            ->when(
                $stockStatus === 'empty',
                fn ($query) => $query->where(
                    'available_stock',
                    '<=',
                    0
                )
            )
            ->when(
                $stockStatus === 'held',
                fn ($query) => $query->whereColumn(
                    'available_stock',
                    '<',
                    'stock'
                )
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                AdminTable::perPage($request)
            )
            ->withQueryString();

        $variants->getCollection()
            ->each(function (ItemVariant $variant) use ($availabilityService, $today) {
                $baseStock = max(0, min((int) $variant->stock, (int) $variant->available_stock));
                $reservedToday = $availabilityService->reservedQuantity($variant, $today, $today);

                $variant->reserved_today = $reservedToday;
                $variant->effective_available_today = max(0, $baseStock - $reservedToday);
            });

        $latestMovements = StockMovement::with(['itemVariant.item', 'user', 'order', 'rentalBooking'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(8)
            ->get();

        return view('admin.item-variant.index', compact('variants', 'stockSummary', 'latestMovements'));
    }

    public function stockHistory(Request $request)
    {
        $filters = $request->only([
            'search',
            'movement_type',
            'date_from',
            'date_to',
        ]);

        $movements = StockMovement::query()
            ->with(['itemVariant.item.category', 'user', 'order', 'rentalBooking'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $search = trim($search);

                $query->where(function ($q) use ($search) {
                    $q->where('notes', 'like', "%{$search}%")
                        ->orWhereHas('itemVariant', function ($variantQuery) use ($search) {
                            $variantQuery->where('sku_code', 'like', "%{$search}%")
                                ->orWhere('size', 'like', "%{$search}%")
                                ->orWhere('color', 'like', "%{$search}%")
                                ->orWhereHas('item', function ($itemQuery) use ($search) {
                                    $itemQuery->where('name', 'like', "%{$search}%");
                                });
                        })
                        ->orWhereHas('order', function ($orderQuery) use ($search) {
                            $orderQuery->where('order_code', 'like', "%{$search}%");
                        })
                        ->orWhereHas('rentalBooking', function ($bookingQuery) use ($search) {
                            $bookingQuery->where('booking_code', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['movement_type'] ?? null, function ($query, $type) {
                $query->where('movement_type', $type);
            })
            ->when($filters['date_from'] ?? null, function ($query, $date) {
                $query->whereDate('created_at', '>=', $date);
            })
            ->when($filters['date_to'] ?? null, function ($query, $date) {
                $query->whereDate('created_at', '<=', $date);
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                AdminTable::perPage($request)
            )
            ->withQueryString();

        return view('admin.item-variant.stock-history', compact('movements', 'filters'));
    }

    public function create()
    {
        $items = $this->getSelectableItems();

        return view('admin.item-variant.create', compact('items'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateVariant($request);

        if ($this->variantExists(
            (int) $validated['item_id'],
            $validated['size'],
            $validated['color'] ?? null
        )) {
            throw ValidationException::withMessages([
                'size' => 'Varian dengan item, ukuran, dan warna tersebut sudah tersedia.',
            ]);
        }

        $validated['sku_code'] = $this->generateSkuCode(
            (int) $validated['item_id'],
            $validated['size'],
            $validated['color'] ?? null
        );

        $validated['available_stock'] = $validated['stock'];

        DB::transaction(function () use ($validated) {
            $variant = ItemVariant::create($validated);

            if ((int) $variant->stock > 0) {
                $this->recordStockMovement(
                    $variant,
                    'initial_stock',
                    (int) $variant->stock,
                    0,
                    (int) $variant->stock,
                    0,
                    (int) $variant->available_stock,
                    'Stok awal saat varian dibuat.'
                );
            }
        });

        return redirect()
            ->route('item-variants.index')
            ->with('success', 'Varian item berhasil ditambahkan dan histori stok awal sudah dicatat.');
    }

    public function edit(ItemVariant $itemVariant)
    {
        $items = $this->getSelectableItems($itemVariant->item_id);

        return view('admin.item-variant.edit', compact('itemVariant', 'items'));
    }

    public function update(Request $request, ItemVariant $itemVariant)
    {
        $validated = $this->validateVariant($request);

        if ($this->variantExists(
            (int) $validated['item_id'],
            $validated['size'],
            $validated['color'] ?? null,
            $itemVariant->id
        )) {
            throw ValidationException::withMessages([
                'size' => 'Varian dengan item, ukuran, dan warna tersebut sudah tersedia.',
            ]);
        }

        DB::transaction(function () use ($itemVariant, $validated) {
            $variant = ItemVariant::query()
                ->whereKey($itemVariant->id)
                ->lockForUpdate()
                ->firstOrFail();

            $stockBefore = (int) $variant->stock;
            $availableBefore = (int) $variant->available_stock;

            $newStock = (int) $validated['stock'];
            $stockDifference = $newStock - $stockBefore;

            $validated['available_stock'] = max(
                0,
                min($newStock, $availableBefore + $stockDifference)
            );

            $validated['sku_code'] = $this->generateSkuCode(
                (int) $validated['item_id'],
                $validated['size'],
                $validated['color'] ?? null,
                $variant->id
            );

            $variant->update($validated);
            $variant->refresh();

            if ($stockBefore !== (int) $variant->stock || $availableBefore !== (int) $variant->available_stock) {
                $this->recordStockMovement(
                    $variant,
                    'variant_update',
                    abs((int) $variant->stock - $stockBefore),
                    $stockBefore,
                    (int) $variant->stock,
                    $availableBefore,
                    (int) $variant->available_stock,
                    'Perubahan stok dari halaman edit varian.'
                );
            }
        });

        return redirect()
            ->route('item-variants.index')
            ->with('success', 'Varian item berhasil diperbarui. Jika stok berubah, histori stok sudah dicatat.');
    }

    public function updateStock(Request $request, ItemVariant $itemVariant, RentalAvailabilityService $availabilityService)
    {
        $validated = $request->validate([
            'stock_action' => 'required|in:add,reduce,set_total,set_available',
            'quantity' => 'required|integer|min:0',
            'notes' => 'nullable|string|max:500',
        ], [
            'stock_action.required' => 'Pilih aksi update stok terlebih dahulu.',
            'quantity.required' => 'Jumlah stok wajib diisi.',
            'quantity.integer' => 'Jumlah stok harus berupa angka bulat.',
            'quantity.min' => 'Jumlah stok tidak boleh kurang dari 0.',
        ]);

        DB::transaction(function () use ($itemVariant, $validated, $availabilityService) {
            $variant = ItemVariant::query()
                ->whereKey($itemVariant->id)
                ->lockForUpdate()
                ->firstOrFail();

            $today = now()->toDateString();
            $reservedToday = $availabilityService->reservedQuantity($variant, $today, $today);

            $action = $validated['stock_action'];
            $quantity = (int) $validated['quantity'];

            $stockBefore = (int) $variant->stock;
            $availableBefore = (int) $variant->available_stock;
            $heldStock = max(0, $stockBefore - $availableBefore);

            $newTotal = $stockBefore;
            $newAvailable = $availableBefore;

            if ($action === 'add') {
                $newTotal = $stockBefore + $quantity;
                $newAvailable = $availableBefore + $quantity;
            }

            if ($action === 'reduce') {
                if ($quantity > $availableBefore) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Stok yang dikurangi tidak boleh melebihi stok siap sewa. Stok siap sewa saat ini: '.$availableBefore.'.',
                    ]);
                }

                $newTotal = $stockBefore - $quantity;
                $newAvailable = $availableBefore - $quantity;
            }

            if ($action === 'set_total') {
                $minimumTotal = $heldStock + $reservedToday;

                if ($quantity < $minimumTotal) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Stok total minimal '.$minimumTotal.' karena ada '.$heldStock.' stok ditahan/tidak siap sewa dan '.$reservedToday.' stok sedang dibooking hari ini.',
                    ]);
                }

                $newTotal = $quantity;
                $newAvailable = max(0, $newTotal - $heldStock);
            }

            if ($action === 'set_available') {
                if ($quantity > $stockBefore) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Stok siap sewa tidak boleh lebih besar dari stok total. Stok total saat ini: '.$stockBefore.'.',
                    ]);
                }

                if ($quantity < $reservedToday) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Stok siap sewa minimal '.$reservedToday.' karena ada booking aktif hari ini.',
                    ]);
                }

                $newAvailable = $quantity;
            }

            if ($newAvailable < $reservedToday) {
                throw ValidationException::withMessages([
                    'quantity' => 'Perubahan stok tidak valid karena stok siap sewa akan lebih kecil dari booking aktif hari ini ('.$reservedToday.').',
                ]);
            }

            $variant->update([
                'stock' => max(0, $newTotal),
                'available_stock' => max(0, min($newAvailable, $newTotal)),
            ]);

            $variant->refresh();

            $this->recordStockMovement(
                $variant,
                $action,
                $quantity,
                $stockBefore,
                (int) $variant->stock,
                $availableBefore,
                (int) $variant->available_stock,
                $validated['notes'] ?? null
            );
        });

        return redirect()
            ->route('item-variants.index')
            ->with('success', 'Stok varian berhasil diperbarui dan histori stok sudah dicatat.');
    }

    public function destroy(ItemVariant $itemVariant)
    {
        if ($itemVariant->orderItemVariants()->exists()) {
            $itemVariant->update(['is_active' => false]);

            return redirect()
                ->route('item-variants.index')
                ->with('success', 'Varian sudah pernah dipakai pada transaksi, sehingga tidak dihapus dan hanya dinonaktifkan.');
        }

        $itemVariant->delete();

        return redirect()
            ->route('item-variants.index')
            ->with('success', 'Varian item berhasil dihapus.');
    }

    private function validateVariant(Request $request): array
    {
        return $request->validate([
            'item_id' => 'required|exists:items,id',
            'size' => 'required|string|max:50',
            'color' => 'nullable|string|max:50',
            'stock' => 'required|integer|min:0',
            'daily_price' => 'required|numeric|min:0',
            'is_active' => 'required|boolean',
        ]);
    }

    private function getSelectableItems(?int $currentItemId = null)
    {
        return Item::with('category')
            ->where(function ($query) use ($currentItemId) {
                $query->where('is_active', true);

                if ($currentItemId) {
                    $query->orWhere('id', $currentItemId);
                }
            })
            ->where(function ($query) use ($currentItemId) {
                $query->whereNotIn(
                    'item_type',
                    ItemOptions::serviceDatabaseValues()
                );

                if ($currentItemId) {
                    $query->orWhere('id', $currentItemId);
                }
            })
            ->orderBy('name')
            ->get();
    }

    private function variantExists(int $itemId, string $size, ?string $color = null, ?int $ignoreId = null): bool
    {
        return ItemVariant::query()
            ->where('item_id', $itemId)
            ->whereRaw('LOWER(size) = ?', [Str::lower(trim($size))])
            ->whereRaw('LOWER(COALESCE(color, "")) = ?', [Str::lower(trim((string) $color))])
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }

    private function generateSkuCode(int $itemId, string $size, ?string $color = null, ?int $ignoreId = null): string
    {
        $item = Item::find($itemId);

        $base = collect([
            'VAR',
            $item?->name,
            $size,
            $color,
        ])
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value) => Str::upper(Str::slug((string) $value, '-')))
            ->implode('-');

        $base = Str::limit($base ?: 'VARIANT', 70, '');
        $sku = $base;
        $counter = 1;

        while (
            ItemVariant::where('sku_code', $sku)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $sku = $base.'-'.$counter;
            $counter++;
        }

        return $sku;
    }

    private function recordStockMovement(
        ItemVariant $variant,
        string $movementType,
        int $quantity,
        int $stockBefore,
        int $stockAfter,
        int $availableBefore,
        int $availableAfter,
        ?string $notes = null
    ): void {
        StockMovement::create([
            'item_variant_id' => $variant->id,
            'user_id' => Auth::id(),
            'movement_type' => $movementType,
            'quantity' => $quantity,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'available_before' => $availableBefore,
            'available_after' => $availableAfter,
            'notes' => $notes,
        ]);
    }
}
