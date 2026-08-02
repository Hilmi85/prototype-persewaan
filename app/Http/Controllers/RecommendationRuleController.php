<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\RecommendationRule;
use App\Services\RuleBasedRecommendationService;
use App\Support\AdminTable;
use App\Support\RentalOptions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RecommendationRuleController extends Controller
{
    /**
     * Lima kondisi inti Rule-Based System.
     *
     * Ukuran tidak menjadi kondisi rule.
     * Ukuran diperiksa setelah bundle ditemukan.
     */
    private const CONDITION_FIELDS = [
        'jenis_acara',
        'kategori_adat',
        'gender',
        'butuh_rias',
        'budget',
    ];

    public function __construct(
        private readonly RuleBasedRecommendationService $recommendationService
    ) {}

    /**
     * Menampilkan seluruh basis pengetahuan.
     */
    public function index(
        Request $request
    ): View {
        $search = AdminTable::search($request);
        $status = $request->query('is_active');
        $bundleId = $request->integer('bundle_id');

        $rules = RecommendationRule::query()
            ->with('bundle')
            ->when(
                $search,
                function (
                    Builder $query,
                    string $search
                ): void {
                    $query->where(
                        function (
                            Builder $query
                        ) use ($search): void {
                            $query
                                ->where(
                                    'rule_code',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'rule_name',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'jenis_acara',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'kategori_adat',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'gender',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'budget',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhereHas(
                                    'bundle',
                                    fn (Builder $bundleQuery) => $bundleQuery->where(
                                        'bundle_name',
                                        'like',
                                        "%{$search}%"
                                    )
                                );
                        }
                    );
                }
            )
            ->when(
                in_array($status, ['0', '1'], true),
                fn (Builder $query) => $query->where(
                    'is_active',
                    (bool) (int) $status
                )
            )
            ->when(
                $bundleId > 0,
                fn (Builder $query) => $query->where(
                    'bundle_id',
                    $bundleId
                )
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                AdminTable::perPage($request)
            )
            ->withQueryString();

        $stats = [
            'total' => RecommendationRule::query()->count(),

            'active' => RecommendationRule::query()
                ->where('is_active', true)
                ->count(),

            'inactive' => RecommendationRule::query()
                ->where('is_active', false)
                ->count(),

            'default_active' => $this
                ->activeDefaultRuleQuery()
                ->count(),
        ];

        $bundleFilters = Bundle::query()
            ->orderBy('bundle_name')
            ->get([
                'id',
                'bundle_code',
                'bundle_name',
            ]);

        return view(
            'admin.recommendation-rule.index',
            compact(
                'rules',
                'stats',
                'bundleFilters'
            )
        );
    }

    /**
     * Form tambah rule.
     */
    public function create(): View
    {
        $bundles = Bundle::query()
            ->where('is_active', true)
            ->orderByDesc('is_custom')
            ->orderBy('bundle_name')
            ->get();

        return view(
            'admin.recommendation-rule.create',
            array_merge(
                [
                    'bundles' => $bundles,
                ],
                $this->getFormOptions()
            )
        );
    }

    /**
     * Menyimpan rule baru.
     */
    public function store(
        Request $request
    ): RedirectResponse {
        $this->prepareRequest($request);

        $validated = $this->validateRule(
            $request
        );

        $payload = $this->recommendationService
            ->normalizeRulePayload($validated);

        if (empty($payload['rule_code'])) {
            $payload['rule_code'] =
                $this->recommendationService
                    ->buildRuleCode($payload);
        }

        $this->validateBusinessRules(
            $payload
        );

        try {
            DB::transaction(
                function () use ($payload): void {
                    RecommendationRule::query()
                        ->create($payload);
                }
            );
        } catch (QueryException $exception) {
            $this->convertDatabaseException(
                $exception
            );
        }

        return redirect()
            ->route(
                'recommendation-rules.index'
            )
            ->with(
                'success',
                'Rule rekomendasi berhasil ditambahkan.'
            );
    }

    /**
     * Form edit rule.
     */
    public function edit(
        RecommendationRule $recommendationRule
    ): View {
        $recommendationRule->loadMissing(
            'bundle'
        );

        /*
         * Semua bundle aktif ditampilkan.
         * Bundle lama tetap ditampilkan walaupun sudah nonaktif.
         */
        $bundles = Bundle::query()
            ->where(
                function (
                    Builder $query
                ) use ($recommendationRule): void {
                    $query
                        ->where(
                            'is_active',
                            true
                        )
                        ->orWhere(
                            'id',
                            $recommendationRule->bundle_id
                        );
                }
            )
            ->orderByDesc('is_custom')
            ->orderBy('bundle_name')
            ->get();

        return view(
            'admin.recommendation-rule.edit',
            array_merge(
                [
                    'recommendationRule' => $recommendationRule,

                    'bundles' => $bundles,
                ],
                $this->getFormOptions()
            )
        );
    }

    /**
     * Memperbarui rule.
     */
    public function update(
        Request $request,
        RecommendationRule $recommendationRule
    ): RedirectResponse {
        $this->prepareRequest($request);

        $validated = $this->validateRule(
            $request,
            $recommendationRule
        );

        $payload = $this->recommendationService
            ->normalizeRulePayload($validated);

        if (empty($payload['rule_code'])) {
            $payload['rule_code'] =
                $this->recommendationService
                    ->buildRuleCode(
                        $payload,
                        $recommendationRule->id
                    );
        }

        $this->validateBusinessRules(
            $payload,
            $recommendationRule
        );

        try {
            DB::transaction(
                function () use (
                    $recommendationRule,
                    $payload
                ): void {
                    $recommendationRule->update(
                        $payload
                    );
                }
            );
        } catch (QueryException $exception) {
            $this->convertDatabaseException(
                $exception
            );
        }

        return redirect()
            ->route(
                'recommendation-rules.index'
            )
            ->with(
                'success',
                'Rule rekomendasi berhasil diperbarui.'
            );
    }

    /**
     * Mengaktifkan kembali rule yang sebelumnya dinonaktifkan.
     */
    public function activate(
        RecommendationRule $recommendationRule
    ): RedirectResponse {
        if ((bool) $recommendationRule->is_active) {
            return redirect()
                ->route(
                    'recommendation-rules.index'
                )
                ->with(
                    'success',
                    'Rule rekomendasi sudah dalam status aktif.'
                );
        }

        $payload = $recommendationRule->only([
            'bundle_id',
            'jenis_acara',
            'kategori_adat',
            'gender',
            'butuh_rias',
            'budget',
            'priority',
        ]);
        $payload['is_active'] = true;

        try {
            $this->validateBusinessRules(
                $payload,
                $recommendationRule
            );
        } catch (ValidationException $exception) {
            $message = collect(
                $exception->errors()
            )->flatten()->first();

            return redirect()
                ->route(
                    'recommendation-rules.index'
                )
                ->with(
                    'error',
                    $message
                        ?: 'Rule rekomendasi tidak dapat diaktifkan.'
                );
        }

        $recommendationRule->update([
            'is_active' => true,
        ]);

        return redirect()
            ->route(
                'recommendation-rules.index'
            )
            ->with(
                'success',
                'Rule rekomendasi berhasil diaktifkan.'
            );
    }

    /**
     * Route DELETE hanya menonaktifkan rule.
     *
     * Rule tidak dihapus permanen karena merupakan
     * bagian basis pengetahuan sistem.
     */
    public function destroy(
        RecommendationRule $recommendationRule
    ): RedirectResponse {
        if (! (bool) $recommendationRule->is_active) {
            return redirect()
                ->route(
                    'recommendation-rules.index'
                )
                ->with(
                    'success',
                    'Rule rekomendasi sudah dalam status nonaktif.'
                );
        }

        /*
         * Default terakhir tidak boleh dinonaktifkan.
         */
        if (
            $this->isStoredDefaultRule(
                $recommendationRule
            )
            && ! $this->hasOtherActiveDefaultRule(
                $recommendationRule->id
            )
        ) {
            return redirect()
                ->route(
                    'recommendation-rules.index'
                )
                ->with(
                    'error',
                    'Rule default aktif terakhir tidak boleh '
                    .'dinonaktifkan. Buat atau aktifkan rule '
                    .'default lain yang menuju Paket Custom '
                    .'terlebih dahulu.'
                );
        }

        $recommendationRule->update([
            'is_active' => false,
        ]);

        return redirect()
            ->route(
                'recommendation-rules.index'
            )
            ->with(
                'success',
                'Rule rekomendasi berhasil dinonaktifkan. '
                .'Data rule tetap tersimpan di database.'
            );
    }

    /**
     * Pilihan form admin.
     */
    private function getFormOptions(): array
    {
        return $this->recommendationService->formOptions();
    }

    /**
     * Validasi struktur input.
     */
    private function validateRule(
        Request $request,
        ?RecommendationRule $recommendationRule = null
    ): array {
        return $request->validate(
            [
                'rule_code' => [
                    'nullable',
                    'string',
                    'max:255',

                    Rule::unique(
                        'recommendation_rules',
                        'rule_code'
                    )->ignore(
                        $recommendationRule?->id
                    ),
                ],

                'rule_name' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'bundle_id' => [
                    'required',
                    'integer',
                    'exists:bundles,id',
                ],

                'jenis_acara' => [
                    'nullable',
                    Rule::in($this->getFormOptions()['jenisAcaraOptions']),
                ],

                'kategori_adat' => [
                    'nullable',
                    Rule::in($this->getFormOptions()['kategoriAdatOptions']),
                ],

                'gender' => [
                    'nullable',

                    Rule::in($this->getFormOptions()['genderOptions']),
                ],

                'butuh_rias' => [
                    'nullable',

                    Rule::in([
                        '0',
                        '1',
                        0,
                        1,
                        false,
                        true,
                    ]),
                ],

                'budget' => [
                    'nullable',

                    Rule::in($this->getFormOptions()['budgetOptions']),
                ],

                'priority' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:999999',
                ],

                'is_active' => [
                    'required',

                    Rule::in([
                        '0',
                        '1',
                        0,
                        1,
                        false,
                        true,
                    ]),
                ],

                'notes' => [
                    'nullable',
                    'string',
                    'max:5000',
                ],
            ],
            [
                'rule_code.unique' => 'Kode rule sudah digunakan.',

                'rule_name.required' => 'Nama rule wajib diisi.',

                'bundle_id.required' => 'Output paket bundling wajib dipilih.',

                'bundle_id.exists' => 'Paket bundling yang dipilih tidak ditemukan.',

                'gender.in' => 'Pilihan gender tidak valid.',

                'butuh_rias.in' => 'Pilihan kebutuhan rias tidak valid.',

                'budget.in' => 'Kategori budget tidak valid.',

                'priority.required' => 'Prioritas wajib diisi.',

                'priority.integer' => 'Prioritas harus berupa angka bulat.',

                'priority.min' => 'Prioritas minimal bernilai 1.',

                'priority.max' => 'Prioritas maksimal bernilai 999999.',

                'is_active.required' => 'Status rule wajib dipilih.',

                'is_active.in' => 'Status rule tidak valid.',

                'notes.max' => 'Catatan maksimal 5000 karakter.',
            ]
        );
    }

    /**
     * Validasi aturan bisnis basis pengetahuan.
     */
    private function validateBusinessRules(
        array $payload,
        ?RecommendationRule $currentRule = null
    ): void {
        $bundle = Bundle::query()->find(
            $payload['bundle_id']
            ?? null
        );

        if (! $bundle) {
            throw ValidationException::withMessages([
                'bundle_id' => 'Paket bundling yang dipilih tidak ditemukan.',
            ]);
        }

        $isActive = (bool) (
            $payload['is_active']
            ?? false
        );

        $isDefaultRule =
            $this->isDefaultRulePayload(
                $payload
            );

        /*
         * Rule aktif hanya boleh menggunakan bundle aktif.
         */
        if (
            $isActive
            && ! (bool) $bundle->is_active
        ) {
            throw ValidationException::withMessages([
                'bundle_id' => 'Rule aktif hanya boleh menggunakan '
                    .'paket bundling yang masih aktif.',
            ]);
        }

        /*
         * Semua kondisi kosong berarti ELSE/default.
         * Outputnya wajib Paket Custom.
         */
        if (
            $isDefaultRule
            && ! (bool) $bundle->is_custom
        ) {
            throw ValidationException::withMessages([
                'bundle_id' => 'Rule tanpa kondisi adalah ELSE/default '
                    .'dan wajib menghasilkan Paket Custom.',
            ]);
        }

        /*
         * Default aktif terakhir tidak boleh diubah menjadi
         * nonaktif atau menjadi rule biasa.
         */
        if (
            $currentRule
            && (bool) $currentRule->is_active
            && $this->isStoredDefaultRule(
                $currentRule
            )
            && (
                ! $isActive
                || ! $isDefaultRule
            )
            && ! $this->hasOtherActiveDefaultRule(
                $currentRule->id
            )
        ) {
            throw ValidationException::withMessages([
                'is_active' => 'Rule default aktif terakhir tidak boleh '
                    .'dinonaktifkan atau diubah menjadi rule biasa. '
                    .'Buat default lain yang menuju Paket Custom '
                    .'terlebih dahulu.',
            ]);
        }

        /*
         * Cegah kondisi dan bundle yang sama persis.
         */
        $duplicateRule =
            RecommendationRule::query()
                ->where(
                    'bundle_id',
                    $payload['bundle_id']
                );

        $this->applyConditionSignature(
            $duplicateRule,
            $payload
        );

        $this->excludeCurrentRule(
            $duplicateRule,
            $currentRule
        );

        if ($duplicateRule->exists()) {
            throw ValidationException::withMessages([
                'rule_name' => 'Rule dengan kondisi dan output paket '
                    .'yang sama sudah tersedia.',
            ]);
        }

        if (! $isActive) {
            return;
        }

        /*
         * Kondisi sama boleh memiliki alternatif,
         * tetapi priority aktifnya harus berbeda.
         */
        $ambiguousRule =
            RecommendationRule::query()
                ->where(
                    'is_active',
                    true
                )
                ->where(
                    'priority',
                    $payload['priority']
                );

        $this->applyConditionSignature(
            $ambiguousRule,
            $payload
        );

        $this->excludeCurrentRule(
            $ambiguousRule,
            $currentRule
        );

        if ($ambiguousRule->exists()) {
            throw ValidationException::withMessages([
                'priority' => 'Terdapat rule aktif dengan kondisi '
                    .'dan prioritas yang sama. '
                    .'Gunakan prioritas berbeda.',
            ]);
        }

        /*
         * Hanya satu default yang boleh aktif.
         */
        if ($isDefaultRule) {
            $defaultRule =
                $this->activeDefaultRuleQuery();

            $this->excludeCurrentRule(
                $defaultRule,
                $currentRule
            );

            if ($defaultRule->exists()) {
                throw ValidationException::withMessages([
                    'rule_name' => 'Hanya boleh terdapat satu rule '
                        .'default aktif untuk kondisi '
                        .'ELSE/Paket Custom.',
                ]);
            }
        }
    }

    /**
     * Membersihkan input.
     */
    private function prepareRequest(
        Request $request
    ): void {
        $nullableFields = [
            'rule_code',
            'jenis_acara',
            'kategori_adat',
            'gender',
            'butuh_rias',
            'budget',
            'notes',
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

        if (! empty($prepared['rule_code'])) {
            $prepared['rule_code'] =
                mb_strtoupper(
                    $prepared['rule_code']
                );
        }

        $prepared['jenis_acara'] = RentalOptions::canonicalJenisAcara(
            $prepared['jenis_acara'],
            true
        );
        $prepared['kategori_adat'] = RentalOptions::canonicalKategoriAdat(
            $prepared['kategori_adat'],
            true
        );
        $prepared['gender'] = RentalOptions::canonicalGender(
            $prepared['gender'],
            true
        );
        $prepared['budget'] = RentalOptions::canonicalBudget(
            $prepared['budget'],
            true
        );
        $prepared['butuh_rias'] = RentalOptions::canonicalBoolean(
            $prepared['butuh_rias'],
            true
        );

        if (! RentalOptions::usesKategoriAdat($prepared['jenis_acara'])) {
            $prepared['kategori_adat'] = null;
        }
        if (! RentalOptions::usesGender($prepared['jenis_acara'])) {
            $prepared['gender'] = null;
        }
        if (! RentalOptions::usesButuhRias($prepared['jenis_acara'])) {
            $prepared['butuh_rias'] = null;
        }

        if (
            is_string(
                $request->input(
                    'rule_name'
                )
            )
        ) {
            $prepared['rule_name'] =
                preg_replace(
                    '/\s+/u',
                    ' ',
                    trim(
                        (string) $request->input(
                            'rule_name'
                        )
                    )
                );
        }

        $request->merge($prepared);
    }

    /**
     * Menerapkan signature kondisi ke query.
     */
    private function applyConditionSignature(
        Builder $query,
        array $payload
    ): void {
        foreach (
            self::CONDITION_FIELDS as $field
        ) {
            $value = $payload[$field]
                ?? null;

            if (
                $value === null
                || $value === ''
            ) {
                $query->where(
                    function (
                        Builder $conditionQuery
                    ) use ($field): void {
                        $conditionQuery
                            ->whereNull($field);

                        if ($field !== 'butuh_rias') {
                            $conditionQuery
                                ->orWhere(
                                    $field,
                                    ''
                                );
                        }
                    }
                );

                continue;
            }

            if ($field === 'butuh_rias') {
                $query->where(
                    $field,
                    (bool) $value
                );

                continue;
            }

            $query->whereRaw(
                'LOWER(TRIM(`'
                .$field
                .'`)) = ?',
                [
                    mb_strtolower(
                        trim(
                            (string) $value
                        )
                    ),
                ]
            );
        }
    }

    private function excludeCurrentRule(
        Builder $query,
        ?RecommendationRule $currentRule
    ): void {
        if (! $currentRule) {
            return;
        }

        $query->where(
            'id',
            '!=',
            $currentRule->id
        );
    }

    /**
     * Query default aktif.
     */
    private function activeDefaultRuleQuery(): Builder
    {
        return RecommendationRule::query()
            ->where(
                'is_active',
                true
            )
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
            );
    }

    private function hasOtherActiveDefaultRule(
        int $ignoreId
    ): bool {
        return $this->activeDefaultRuleQuery()
            ->where(
                'id',
                '!=',
                $ignoreId
            )
            ->exists();
    }

    private function isDefaultRulePayload(
        array $payload
    ): bool {
        foreach (
            self::CONDITION_FIELDS as $field
        ) {
            $value = $payload[$field]
                ?? null;

            if (
                $value !== null
                && $value !== ''
            ) {
                return false;
            }
        }

        return true;
    }

    private function isStoredDefaultRule(
        RecommendationRule $rule
    ): bool {
        foreach (
            self::CONDITION_FIELDS as $field
        ) {
            $value = $rule->getAttribute(
                $field
            );

            if (
                $value !== null
                && $value !== ''
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Mengubah error constraint menjadi pesan admin.
     */
    private function convertDatabaseException(
        QueryException $exception
    ): never {
        if (
            (string) $exception->getCode()
            === '23000'
        ) {
            throw ValidationException::withMessages([
                'rule_code' => 'Data rule bertabrakan dengan data '
                    .'yang sudah tersimpan. Periksa kode, '
                    .'kondisi, output bundle, dan prioritas.',
            ]);
        }

        throw $exception;
    }
}
