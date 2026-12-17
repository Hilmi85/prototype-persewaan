<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Support\AdminTable;
use App\Support\ItemImage;
use App\Support\ItemOptions;
use App\Support\MakeupServiceOptions;
use App\Support\RentalOptions;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        $search = AdminTable::search($request);
        $categoryId = $request->integer('category_id');
        $itemType = ItemOptions::canonicalType(
            $request->query('item_type'),
            true
        );
        $status = $request->query('is_active');

        $items = Item::with('category')
            ->when(
                $search,
                function ($query, string $search): void {
                    $query->where(
                        function ($query) use ($search): void {
                            $query
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere(
                                    'description',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'adat_category',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhereHas(
                                    'category',
                                    fn ($categoryQuery) => $categoryQuery
                                        ->where(
                                            'cat_name',
                                            'like',
                                            "%{$search}%"
                                        )
                                );
                        }
                    );
                }
            )
            ->when(
                $categoryId > 0,
                fn ($query) => $query->where(
                    'category_id',
                    $categoryId
                )
            )
            ->when(
                in_array(
                    $itemType,
                    ItemOptions::values(),
                    true
                ),
                fn ($query) => $query->where(
                    'item_type',
                    $itemType
                )
            )
            ->when(
                in_array($status, ['0', '1'], true),
                fn ($query) => $query->where(
                    'is_active',
                    (bool) (int) $status
                )
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                AdminTable::perPage($request)
            )
            ->withQueryString();

        $categories = Category::query()
            ->orderBy('cat_name')
            ->get();

        return view(
            'admin.item.index',
            [
                'items' => $items,
                'categories' => $categories,
                'itemTypeOptions' => ItemOptions::types(),
            ]
        );
    }

    public function create()
    {
        $categories = Category::orderBy('cat_name')->get();

        return view('admin.item.create', compact('categories'))
            ->with($this->formOptions());
    }

    public function store(Request $request)
    {
        $this->normalizeOptions($request);
        $validated = $this->validateItem($request);
        $imageName = null;

        try {
            if ($request->hasFile('img')) {
                $imageName = $this->storeImage(
                    $request->file('img')
                );
                $validated['img'] = $imageName;
            }

            Item::create($validated);
        } catch (Throwable $exception) {
            $this->deleteImage($imageName);
            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Item belum berhasil disimpan. Periksa gambar dan data '
                    .'yang diisi, lalu coba kembali.'
                );
        }

        return redirect()->route('items.index')->with('success', 'Item berhasil ditambahkan.');
    }

    public function edit(Item $item)
    {
        $categories = Category::orderBy('cat_name')->get();

        return view('admin.item.edit', compact('item', 'categories'))
            ->with($this->formOptions());
    }

    public function update(Request $request, Item $item)
    {
        $this->normalizeOptions($request);
        $validated = $this->validateItem($request);
        $imageName = null;

        try {
            if ($request->hasFile('img')) {
                $imageName = $this->storeImage(
                    $request->file('img')
                );
                $validated['img'] = $imageName;
            }

            $item->update($validated);
        } catch (Throwable $exception) {
            $this->deleteImage($imageName);
            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Item belum berhasil diperbarui. Periksa gambar dan '
                    .'data yang diisi, lalu coba kembali.'
                );
        }

        return redirect()->route('items.index')->with('success', 'Item berhasil diperbarui.');
    }

    public function destroy(Item $item)
    {
        if (
            $item->bundleItems()->exists()
            || $item->orderItems()->exists()
            || $item->itemVariants()->exists()
        ) {
            $item->update(['is_active' => false]);

            return redirect()
                ->route('items.index')
                ->with(
                    'success',
                    'Item masih terhubung dengan varian, paket, atau '
                    .'transaksi sehingga tidak dihapus dan hanya '
                    .'dinonaktifkan.'
                );
        }

        $item->delete();

        return redirect()->route('items.index')->with('success', 'Item berhasil dihapus.');
    }

    public function updateStatus(Item $item)
    {
        $isActive = ! (bool) $item->is_active;

        $item->update([
            'is_active' => $isActive,
        ]);

        return back()->with(
            'success',
            $isActive
                ? 'Item berhasil diaktifkan dan dapat ditampilkan kepada pelanggan.'
                : 'Item berhasil dinonaktifkan dan tidak ditampilkan kepada pelanggan.'
        );
    }

    private function normalizeOptions(Request $request): void
    {
        $itemType = ItemOptions::canonicalType(
            $request->input('item_type')
        );
        $isService = ItemOptions::isService($itemType);

        $request->merge([
            'name' => RentalOptions::nullableText($request->input('name')),
            'description' => RentalOptions::nullableText(
                $request->input('description')
            ),
            'item_type' => $itemType,
            'adat_category' => RentalOptions::nullableText(
                $request->input('adat_category')
            ),
            'gender' => RentalOptions::canonicalGender(
                $request->input('gender'),
                true
            ),
            'service_pricing_type' => $isService
                ? MakeupServiceOptions::canonicalPricingType(
                    $request->input('service_pricing_type')
                )
                : null,
            'service_duration_minutes' => $isService
                ? max(15, (int) $request->input(
                    'service_duration_minutes',
                    90
                ))
                : null,
            'service_slot_capacity' => $isService
                ? max(1, (int) $request->input(
                    'service_slot_capacity',
                    1
                ))
                : null,
        ]);
    }

    private function validateItem(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'service_pricing_type' => [
                Rule::requiredIf(
                    ItemOptions::isService($request->input('item_type'))
                ),
                'nullable',
                Rule::in(array_keys(MakeupServiceOptions::pricingTypes())),
            ],
            'service_duration_minutes' => [
                Rule::requiredIf(
                    ItemOptions::isService($request->input('item_type'))
                ),
                'nullable',
                'integer',
                'min:15',
                'max:720',
            ],
            'service_slot_capacity' => [
                Rule::requiredIf(
                    ItemOptions::isService($request->input('item_type'))
                ),
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')
                    ->whereNull('deleted_at'),
            ],
            'item_type' => ['required', Rule::in(ItemOptions::values())],
            'adat_category' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(RentalOptions::gender())],
            'img' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,webp',
                'max:5120',
            ],
            'is_active' => ['required', 'boolean'],
        ], [
            'img.image' => 'File foto harus berupa gambar yang valid.',
            'img.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'img.max' => 'Ukuran foto maksimal 5 MB.',
        ]);
    }

    private function storeImage(UploadedFile $image): string
    {
        $directory = public_path('img_item_upload');
        File::ensureDirectoryExists($directory, 0755, true);

        $extension = strtolower(
            $image->guessExtension()
                ?: $image->getClientOriginalExtension()
                ?: 'jpg'
        );
        $imageName = Str::uuid()->toString().'.'.$extension;
        $image->move($directory, $imageName);

        if (! ItemImage::optimizeFile($directory.DIRECTORY_SEPARATOR.$imageName)) {
            logger()->notice('Gambar item tersimpan tanpa derivative WebP.');
        }

        return $imageName;
    }

    private function deleteImage(?string $imageName): void
    {
        if (! $imageName) {
            return;
        }

        $imageName = basename($imageName);

        File::delete([
            public_path('img_item_upload/'.$imageName),
            public_path('img_item_upload/'.ItemImage::optimizedFilename($imageName)),
        ]);
    }

    private function formOptions(): array
    {
        return [
            'itemTypeOptions' => ItemOptions::types(),
            'themeOptions' => collect(RentalOptions::kategoriAdat())
                ->merge(
                    Item::withTrashed()
                        ->whereNotNull('adat_category')
                        ->where('adat_category', '!=', '')
                        ->distinct()
                        ->orderBy('adat_category')
                        ->pluck('adat_category')
                )
                ->filter()
                ->unique()
                ->values(),
            'genderOptions' => RentalOptions::gender(),
            'servicePricingOptions' => MakeupServiceOptions::pricingTypes(),
        ];
    }
}
