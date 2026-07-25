<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BundleController extends Controller
{
    public function index(): View
    {
        $bundles = Bundle::query()
            ->with([
                'bundleItems.item.category',
            ])
            ->withCount([
                'recommendationRules',

                'recommendationRules as active_recommendation_rules_count' =>
                    function (
                        Builder $query
                    ): void {
                        $query->where(
                            'is_active',
                            true
                        );
                    },

                'orderBundles',
            ])
            ->latest()
            ->get();

        return view(
            'admin.bundle.index',
            compact('bundles')
        );
    }

    public function create(): View
    {
        $items = $this->getSelectableItems();

        return view(
            'admin.bundle.create',
            compact('items')
        );
    }

    public function store(
        Request $request
    ): RedirectResponse {
        $this->prepareRequest($request);

        $validated = $this->validateBundle(
            $request
        );

        $payload = $this->bundlePayload(
            $validated
        );

        try {
            DB::transaction(
                function () use (
                    $payload,
                    $validated
                ): void {
                    $bundle = Bundle::query()
                        ->create($payload);

                    $this->syncBundleItems(
                        $bundle,
                        $validated['bundle_items'],
                        $validated['item_quantities']
                            ?? [],
                        $validated['item_required']
                            ?? []
                    );
                }
            );
        } catch (QueryException $exception) {
            $this->convertDatabaseException(
                $exception
            );
        }

        return redirect()
            ->route('bundles.index')
            ->with(
                'success',
                'Bundle berhasil ditambahkan.'
            );
    }

    public function edit(
        Bundle $bundle
    ): View {
        $bundle->load([
            'bundleItems.item.category',
            'recommendationRules',
        ]);

        /*
         * Item lama tetap ditampilkan meskipun sekarang nonaktif,
         * agar tidak hilang diam-diam saat bundle diedit.
         */
        $items = $this->getSelectableItems(
            $bundle
        );

        return view(
            'admin.bundle.edit',
            compact(
                'bundle',
                'items'
            )
        );
    }

    public function update(
        Request $request,
        Bundle $bundle
    ): RedirectResponse {
        $this->prepareRequest($request);

        $validated = $this->validateBundle(
            $request,
            $bundle
        );

        $payload = $this->bundlePayload(
            $validated
        );

        $this->validateBundleIntegrity(
            $bundle,
            $payload
        );

        try {
            DB::transaction(
                function () use (
                    $bundle,
                    $payload,
                    $validated
                ): void {
                    $bundle->update($payload);

                    $this->syncBundleItems(
                        $bundle,
                        $validated['bundle_items'],
                        $validated['item_quantities']
                            ?? [],
                        $validated['item_required']
                            ?? []
                    );
                }
            );
        } catch (QueryException $exception) {
            $this->convertDatabaseException(
                $exception
            );
        }

        return redirect()
            ->route('bundles.index')
            ->with(
                'success',
                'Bundle berhasil diperbarui.'
            );
    }

    /**
     * Perlindungan penghapusan bundle.
     *
     * 1. Bundle dengan rule aktif tidak boleh dihapus/nonaktif.
     * 2. Bundle dengan histori rule/order hanya dinonaktifkan.
     * 3. Bundle yang belum pernah digunakan boleh dihapus.
     */
    public function destroy(
        Bundle $bundle
    ): RedirectResponse {
        $activeRuleCount =
            $bundle->recommendationRules()
                ->where(
                    'is_active',
                    true
                )
                ->count();

        if ($activeRuleCount > 0) {
            return redirect()
                ->route('bundles.index')
                ->with(
                    'error',
                    'Bundle tidak dapat dihapus atau '
                    . 'dinonaktifkan karena masih digunakan oleh '
                    . $activeRuleCount
                    . ' rule aktif. Nonaktifkan atau pindahkan '
                    . 'rule tersebut terlebih dahulu.'
                );
        }

        $ruleCount =
            $bundle->recommendationRules()
                ->count();

        $orderCount =
            $bundle->orderBundles()
                ->count();

        /*
         * Bundle yang memiliki histori tidak dihapus permanen.
         */
        if (
            $ruleCount > 0
            || $orderCount > 0
        ) {
            if ((bool) $bundle->is_active) {
                $bundle->update([
                    'is_active' => false,
                ]);

                return redirect()
                    ->route('bundles.index')
                    ->with(
                        'success',
                        'Bundle tidak dihapus karena sudah '
                        . 'digunakan oleh rule atau transaksi. '
                        . 'Bundle berhasil dinonaktifkan agar '
                        . 'riwayat tetap aman.'
                    );
            }

            return redirect()
                ->route('bundles.index')
                ->with(
                    'success',
                    'Bundle sudah nonaktif dan tetap disimpan '
                    . 'karena memiliki riwayat rule atau transaksi.'
                );
        }

        try {
            DB::transaction(
                function () use ($bundle): void {
                    $bundle->bundleItems()
                        ->delete();

                    $bundle->delete();
                }
            );
        } catch (QueryException $exception) {
            return redirect()
                ->route('bundles.index')
                ->with(
                    'error',
                    'Bundle tidak dapat dihapus karena masih '
                    . 'terhubung dengan data lain. '
                    . 'Nonaktifkan bundle sebagai gantinya.'
                );
        }

        return redirect()
            ->route('bundles.index')
            ->with(
                'success',
                'Bundle yang belum pernah digunakan '
                . 'berhasil dihapus.'
            );
    }

    private function validateBundle(
        Request $request,
        ?Bundle $bundle = null
    ): array {
        return $request->validate(
            [
                'bundle_code' => [
                    'required',
                    'string',
                    'max:255',

                    Rule::unique(
                        'bundles',
                        'bundle_code'
                    )->ignore(
                        $bundle?->id
                    ),
                ],

                'bundle_name' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'description' => [
                    'nullable',
                    'string',
                    'max:10000',
                ],

                'jenis_acara' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

                'kategori_adat' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

                'gender' => [
                    'nullable',

                    Rule::in([
                        'Laki-laki',
                        'Perempuan',
                        'Unisex',
                    ]),
                ],

                'butuh_rias' => [
                    'required',
                    'boolean',
                ],

                'budget_category' => [
                    'nullable',

                    Rule::in([
                        'Rendah',
                        'Sedang',
                        'Tinggi',
                    ]),
                ],

                'price' => [
                    'required',
                    'numeric',
                    'min:0',
                    'max:9999999999.99',
                ],

                'is_custom' => [
                    'required',
                    'boolean',
                ],

                'is_active' => [
                    'required',
                    'boolean',
                ],

                'bundle_items' => [
                    'required',
                    'array',
                    'min:1',
                ],

                'bundle_items.*' => [
                    'required',
                    'integer',
                    'distinct',
                    Rule::exists(
                        'items',
                        'id'
                    ),
                ],

                'item_quantities' => [
                    'nullable',
                    'array',
                ],

                'item_quantities.*' => [
                    'nullable',
                    'integer',
                    'min:1',
                    'max:9999',
                ],

                'item_required' => [
                    'nullable',
                    'array',
                ],

                'item_required.*' => [
                    'nullable',
                    'boolean',
                ],
            ],
            [
                'bundle_code.required' =>
                    'Kode bundle wajib diisi.',

                'bundle_code.unique' =>
                    'Kode bundle sudah digunakan.',

                'bundle_name.required' =>
                    'Nama bundle wajib diisi.',

                'bundle_items.required' =>
                    'Pilih minimal satu item untuk isi bundle.',

                'bundle_items.min' =>
                    'Pilih minimal satu item untuk isi bundle.',

                'bundle_items.*.distinct' =>
                    'Item yang sama tidak boleh dipilih '
                    . 'lebih dari satu kali.',

                'bundle_items.*.exists' =>
                    'Salah satu item yang dipilih '
                    . 'tidak ditemukan.',

                'price.required' =>
                    'Harga bundle wajib diisi.',

                'price.min' =>
                    'Harga bundle tidak boleh negatif.',
            ]
        );
    }

    /**
     * Melindungi bundle yang menjadi output rule aktif.
     */
    private function validateBundleIntegrity(
        Bundle $bundle,
        array $payload
    ): void {
        $activeRules =
            $bundle->recommendationRules()
                ->where(
                    'is_active',
                    true
                );

        $activeRuleCount =
            (clone $activeRules)->count();

        /*
         * Bundle aktif yang digunakan rule aktif
         * tidak boleh dinonaktifkan.
         */
        if (
            $activeRuleCount > 0
            && !(bool) $payload['is_active']
        ) {
            throw ValidationException::withMessages([
                'is_active' =>
                    'Bundle masih digunakan oleh rule aktif '
                    . 'dan tidak boleh dinonaktifkan. '
                    . 'Nonaktifkan atau pindahkan rule tersebut '
                    . 'terlebih dahulu.',
            ]);
        }

        /*
         * Periksa apakah bundle digunakan default aktif.
         */
        $activeDefaultRuleCount =
            (clone $activeRules)
                ->where(
                    function (
                        Builder $query
                    ): void {
                        $query
                            ->whereNull(
                                'jenis_acara'
                            )
                            ->orWhere(
                                'jenis_acara',
                                ''
                            );
                    }
                )
                ->where(
                    function (
                        Builder $query
                    ): void {
                        $query
                            ->whereNull(
                                'kategori_adat'
                            )
                            ->orWhere(
                                'kategori_adat',
                                ''
                            );
                    }
                )
                ->where(
                    function (
                        Builder $query
                    ): void {
                        $query
                            ->whereNull(
                                'gender'
                            )
                            ->orWhere(
                                'gender',
                                ''
                            );
                    }
                )
                ->whereNull(
                    'butuh_rias'
                )
                ->where(
                    function (
                        Builder $query
                    ): void {
                        $query
                            ->whereNull(
                                'budget'
                            )
                            ->orWhere(
                                'budget',
                                ''
                            );
                    }
                )
                ->count();

        /*
         * Output default harus tetap Paket Custom.
         */
        if (
            $activeDefaultRuleCount > 0
            && !(bool) $payload['is_custom']
        ) {
            throw ValidationException::withMessages([
                'is_custom' =>
                    'Bundle ini menjadi output rule '
                    . 'ELSE/default aktif. Status Paket Custom '
                    . 'tidak boleh diubah menjadi Tidak.',
            ]);
        }
    }

    /**
     * Membersihkan input bundle.
     */
    private function prepareRequest(
        Request $request
    ): void {
        $nullableFields = [
            'description',
            'jenis_acara',
            'kategori_adat',
            'gender',
            'budget_category',
        ];

        $prepared = [];

        foreach ($nullableFields as $field) {
            $value = $request->input($field);

            if (is_string($value)) {
                $value = preg_replace(
                    '/\s+/u',
                    ' ',
                    trim($value)
                );
            }

            $prepared[$field] = (
                $value === ''
                || is_null($value)
            )
                ? null
                : $value;
        }

        foreach ([
            'bundle_code',
            'bundle_name',
        ] as $field) {
            $value = $request->input($field);

            if (is_string($value)) {
                $prepared[$field] =
                    preg_replace(
                        '/\s+/u',
                        ' ',
                        trim($value)
                    );
            }
        }

        if (!empty($prepared['bundle_code'])) {
            $prepared['bundle_code'] =
                mb_strtoupper(
                    $prepared['bundle_code']
                );
        }

        $request->merge($prepared);
    }

    private function bundlePayload(
        array $validated
    ): array {
        return [
            'bundle_code' =>
                $validated['bundle_code'],

            'bundle_name' =>
                $validated['bundle_name'],

            'description' =>
                $validated['description']
                ?? null,

            'jenis_acara' =>
                $validated['jenis_acara']
                ?? null,

            'kategori_adat' =>
                $validated['kategori_adat']
                ?? null,

            'gender' =>
                $validated['gender']
                ?? null,

            'butuh_rias' =>
                (bool) $validated['butuh_rias'],

            'budget_category' =>
                $validated['budget_category']
                ?? null,

            'price' =>
                $validated['price'],

            'is_custom' =>
                (bool) $validated['is_custom'],

            'is_active' =>
                (bool) $validated['is_active'],
        ];
    }

    private function syncBundleItems(
        Bundle $bundle,
        array $selectedItemIds,
        array $quantities = [],
        array $requiredStatuses = []
    ): void {
        $selectedItemIds =
            collect($selectedItemIds)
                ->filter()
                ->map(
                    fn ($itemId): int =>
                        (int) $itemId
                )
                ->unique()
                ->values();

        $bundle->bundleItems()->delete();

        foreach ($selectedItemIds as $itemId) {
            $quantity = max(
                1,
                (int) (
                    $quantities[$itemId]
                    ?? 1
                )
            );

            /*
             * Jika status wajib tidak dikirim,
             * item dianggap wajib.
             */
            $isRequired = array_key_exists(
                $itemId,
                $requiredStatuses
            )
                ? (bool) $requiredStatuses[
                    $itemId
                ]
                : true;

            $bundle->bundleItems()->create([
                'item_id' => $itemId,
                'quantity' => $quantity,
                'is_required' => $isRequired,
            ]);
        }
    }

    /**
     * Menampilkan item aktif serta item lama
     * yang sudah terlanjur berada dalam bundle.
     */
    private function getSelectableItems(
        ?Bundle $bundle = null
    ) {
        $existingItemIds = $bundle
            ? $bundle->bundleItems()
                ->pluck('item_id')
                ->all()
            : [];

        return Item::query()
            ->with([
                'category',
                'itemVariants',
            ])
            ->where(
                function (
                    Builder $query
                ) use ($existingItemIds): void {
                    $query->where(
                        'is_active',
                        true
                    );

                    if (!empty($existingItemIds)) {
                        $query->orWhereIn(
                            'id',
                            $existingItemIds
                        );
                    }
                }
            )
            ->orderBy('item_type')
            ->orderBy('name')
            ->get();
    }

    private function convertDatabaseException(
        QueryException $exception
    ): never {
        if (
            (string) $exception->getCode()
            === '23000'
        ) {
            throw ValidationException::withMessages([
                'bundle_code' =>
                    'Data bundle bertabrakan dengan data '
                    . 'yang sudah tersimpan. Periksa kode '
                    . 'bundle dan relasi data lainnya.',
            ]);
        }

        throw $exception;
    }
}
