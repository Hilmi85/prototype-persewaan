<?php

namespace App\Services;

use App\Models\Bundle;
use App\Models\RecommendationRule;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class RuleBasedRecommendationService
{
    /**
     * Lima variabel inti sesuai skripsi.
     * Ukuran tidak dimasukkan ke rule rekomendasi.
     */
    private const CONDITION_FIELDS = [
        'jenis_acara',
        'kategori_adat',
        'gender',
        'butuh_rias',
        'budget',
    ];

    /**
     * Menyediakan pilihan untuk form customer.
     *
     * Pilihan diambil dari bundle aktif dan rule aktif.
     * Nilai default tetap disediakan agar form tidak kosong.
     */
    public function formOptions(): array
    {
        $bundles = Bundle::query()
            ->where('is_active', true)
            ->get();

        $rules = RecommendationRule::query()
            ->active()
            ->get();

        return [
            'jenisAcaraOptions' => $this->cleanOptions(
                collect([
                    'Pernikahan',
                    'Lamaran',
                    'Wisuda',
                    'Photoshoot',
                    'Acara Adat',
                ])
                    ->merge($bundles->pluck('jenis_acara'))
                    ->merge($rules->pluck('jenis_acara'))
            ),

            'kategoriAdatOptions' => $this->cleanOptions(
                collect([
                    'Jawa',
                    'Sunda',
                    'Bali',
                    'Minang',
                    'Modern',
                ])
                    ->merge($bundles->pluck('kategori_adat'))
                    ->merge($rules->pluck('kategori_adat'))
            ),

            'genderOptions' => $this->cleanOptions(
                collect([
                    'Laki-laki',
                    'Perempuan',
                    'Unisex',
                ])
                    ->merge($bundles->pluck('gender'))
                    ->merge($rules->pluck('gender'))
            ),

            'budgetOptions' => [
                'Rendah',
                'Sedang',
                'Tinggi',
            ],
        ];
    }

    /**
     * Menormalkan input customer.
     */
    public function normalizeCriteria(array $criteria): array
    {
        return [
            'jenis_acara' => $this->normalizeLabel(
                $criteria['jenis_acara'] ?? null
            ),

            'kategori_adat' => $this->normalizeLabel(
                $criteria['kategori_adat'] ?? null
            ),

            'gender' => $this->normalizeGender(
                $criteria['gender'] ?? null
            ),

            'butuh_rias' => $this->normalizeBoolean(
                $criteria['butuh_rias'] ?? null,
                false
            ),

            'budget' => $this->normalizeBudget(
                $criteria['budget'] ?? null
            ),
        ];
    }

    /**
     * Digunakan oleh controller admin pada batch berikutnya.
     *
     * Fungsinya agar nilai yang disimpan ke recommendation_rules
     * mempunyai format yang konsisten.
     */
    public function normalizeRulePayload(array $payload): array
    {
        return [
            'rule_code' => $this->normalizeRuleCode(
                $payload['rule_code'] ?? null
            ),

            'rule_name' => $this->normalizeLabel(
                $payload['rule_name'] ?? null
            ),

            'bundle_id' => isset($payload['bundle_id'])
                && $payload['bundle_id'] !== ''
                    ? (int) $payload['bundle_id']
                    : null,

            'jenis_acara' => $this->normalizeLabel(
                $payload['jenis_acara'] ?? null
            ),

            'kategori_adat' => $this->normalizeLabel(
                $payload['kategori_adat'] ?? null
            ),

            'gender' => $this->normalizeGender(
                $payload['gender'] ?? null,
                true
            ),

            'butuh_rias' => $this->normalizeBoolean(
                $payload['butuh_rias'] ?? null,
                true
            ),

            'budget' => $this->normalizeBudget(
                $payload['budget'] ?? null,
                true
            ),

            'priority' => isset($payload['priority'])
                && $payload['priority'] !== ''
                    ? max(1, (int) $payload['priority'])
                    : 1,

            'is_active' => $this->normalizeBoolean(
                $payload['is_active'] ?? true,
                false
            ),

            'notes' => $this->normalizeNullableText(
                $payload['notes'] ?? null
            ),
        ];
    }

    /**
     * Mesin inferensi utama Rule-Based System.
     *
     * Tahapan:
     * 1. Mengambil rule aktif dan bundle aktif.
     * 2. Mencocokkan kondisi IF dengan input customer.
     * 3. Mengutamakan rule yang paling spesifik.
     * 4. Jika sama spesifik, prioritas terkecil dipilih dahulu.
     * 5. Memeriksa ketersediaan item dan varian bundle.
     * 6. Jika bundle utama tidak tersedia, memilih rule cocok berikutnya.
     * 7. Rule tanpa kondisi menjadi ELSE atau Paket Custom.
     */
    public function findRecommendation(array $criteria): array
    {
        $criteria = $this->normalizeCriteria($criteria);

        $matchedRules = RecommendationRule::query()
            ->active()

            // Rule hanya boleh menghasilkan bundle aktif.
            ->whereHas('bundle', function ($query) {
                $query->where('is_active', true);
            })

            // Mengambil isi bundle hingga varian item.
            ->with([
                'bundle.bundleItems.item.itemVariants',
            ])

            ->get()

            // Mencocokkan kondisi IF.
            ->filter(function (
                RecommendationRule $rule
            ) use ($criteria) {
                return $this->ruleMatches($rule, $criteria);
            })

            // Menghitung tingkat kekhususan dan ketersediaan.
            ->map(function (RecommendationRule $rule) {
                $specificity = $this->ruleSpecificity($rule);

                $availability = $this->checkBundleAvailability(
                    $rule->bundle
                );

                $rule->setAttribute(
                    'recommendation_specificity',
                    $specificity
                );

                $rule->setAttribute(
                    'availability_summary',
                    $availability
                );

                return $rule;
            })

            // Rule paling spesifik diprioritaskan.
            ->sort(function (
                RecommendationRule $left,
                RecommendationRule $right
            ) {
                $specificityComparison =
                    (int) $right->getAttribute(
                        'recommendation_specificity'
                    )
                    <=>
                    (int) $left->getAttribute(
                        'recommendation_specificity'
                    );

                if ($specificityComparison !== 0) {
                    return $specificityComparison;
                }

                // Jika sama spesifik, priority terkecil lebih dahulu.
                $priorityComparison =
                    (int) $left->priority
                    <=>
                    (int) $right->priority;

                if ($priorityComparison !== 0) {
                    return $priorityComparison;
                }

                return (int) $left->id <=> (int) $right->id;
            })

            ->values();

        /**
         * Hanya rule dengan bundle yang tersedia yang boleh dipilih.
         */
        $availableRules = $matchedRules
            ->filter(function (RecommendationRule $rule) {
                return (bool) data_get(
                    $rule->getAttribute('availability_summary'),
                    'is_available',
                    false
                );
            })
            ->values();

        /** @var RecommendationRule|null $selectedRule */
        $selectedRule = $availableRules->first();

        /**
         * Tidak ada rule atau bundle tersedia.
         *
         * Sistem tidak mengambil sembarang bundle aktif karena hal tersebut
         * dapat membuat rekomendasi melenceng dari basis aturan.
         */
        if (!$selectedRule || !$selectedRule->bundle) {
            return [
                'bundle' => null,
                'customBundle' => null,
                'selectedRule' => null,
                'alternativeBundles' => collect(),
                'availabilitySummary' => null,
                'matchType' => null,
                'matchScore' => null,
                'matchedRuleCount' => $matchedRules->count(),
                'unavailableRuleCount' => $matchedRules->count(),
            ];
        }

        $specificity = (int) $selectedRule->getAttribute(
            'recommendation_specificity'
        );

        /**
         * Rule dengan spesifikasi 0 berarti semua kondisi kosong.
         *
         * Contoh:
         * IF kondisi lain
         * THEN Paket Custom
         */
        $isDefaultRule = $specificity === 0;

        /**
         * Alternatif hanya diambil dari rule lain yang:
         * - masih cocok dengan input;
         * - bundle aktif;
         * - item wajib tersedia.
         */
        $alternativeBundles = $availableRules
            ->reject(function (
                RecommendationRule $rule
            ) use ($selectedRule) {
                return (int) $rule->bundle_id
                    ===
                    (int) $selectedRule->bundle_id;
            })
            ->unique('bundle_id')
            ->take(4)
            ->map(function (RecommendationRule $rule) {
                $bundle = $rule->bundle;

                if (!$bundle) {
                    return null;
                }

                $bundle->setAttribute(
                    'recommendation_score',
                    $this->formatSpecificityScore(
                        (int) $rule->getAttribute(
                            'recommendation_specificity'
                        )
                    )
                );

                $bundle->setAttribute(
                    'matched_rule_code',
                    $rule->rule_code
                );

                $bundle->setAttribute(
                    'matched_rule_name',
                    $rule->rule_name
                );

                return $bundle;
            })
            ->filter()
            ->values();

        return [
            // Rule biasa.
            'bundle' => $isDefaultRule
                ? null
                : $selectedRule->bundle,

            // Rule ELSE / Paket Custom.
            'customBundle' => $isDefaultRule
                ? $selectedRule->bundle
                : null,

            'selectedRule' => $selectedRule,

            'alternativeBundles' => $alternativeBundles,

            'availabilitySummary' => $selectedRule->getAttribute(
                'availability_summary'
            ),

            'matchType' => $isDefaultRule
                ? 'custom_fallback'
                : 'rule',

            'matchScore' => $this->formatSpecificityScore(
                $specificity
            ),

            'matchedRuleCount' => $matchedRules->count(),

            'unavailableRuleCount' => $matchedRules
                ->filter(function (RecommendationRule $rule) {
                    return !data_get(
                        $rule->getAttribute(
                            'availability_summary'
                        ),
                        'is_available',
                        false
                    );
                })
                ->count(),
        ];
    }

    /**
     * Membuat kode rule otomatis.
     */
    public function buildRuleCode(
        array $ruleData,
        ?int $ignoreId = null
    ): string {
        $ruleData = $this->normalizeRulePayload($ruleData);

        $segments = [];

        if ($ruleData['jenis_acara']) {
            $segments[] =
                'ACARA-' . $ruleData['jenis_acara'];
        }

        if ($ruleData['kategori_adat']) {
            $segments[] =
                'ADAT-' . $ruleData['kategori_adat'];
        }

        if ($ruleData['gender']) {
            $segments[] =
                'GENDER-' . $ruleData['gender'];
        }

        if (!is_null($ruleData['butuh_rias'])) {
            $segments[] = $ruleData['butuh_rias']
                ? 'RIAS-YA'
                : 'RIAS-TIDAK';
        }

        if ($ruleData['budget']) {
            $segments[] =
                'BUDGET-' . $ruleData['budget'];
        }

        /**
         * Semua kondisi kosong berarti default/ELSE.
         */
        if ($segments === []) {
            $segments[] = 'DEFAULT-CUSTOM';
        }

        $baseCode = 'RULE-' . Str::upper(
            Str::slug(
                implode('-', $segments),
                '-'
            )
        );

        $baseCode = Str::limit(
            $baseCode,
            220,
            ''
        );

        $candidate = $baseCode;
        $counter = 2;

        while (
            $this->ruleCodeExists(
                $candidate,
                $ignoreId
            )
        ) {
            $candidate =
                Str::limit($baseCode, 210, '')
                . '-'
                . $counter;

            $counter++;
        }

        return $candidate;
    }

    /**
     * Mengecek apakah seluruh kondisi rule yang terisi
     * cocok dengan input customer.
     *
     * Kondisi kosong dianggap wildcard.
     */
    private function ruleMatches(
        RecommendationRule $rule,
        array $criteria
    ): bool {
        foreach (self::CONDITION_FIELDS as $field) {
            $ruleValue = $rule->getAttribute($field);

            /**
             * Kondisi kosong berarti berlaku untuk semua nilai.
             */
            if (is_null($ruleValue) || $ruleValue === '') {
                continue;
            }

            /**
             * Boolean dibandingkan sebagai boolean.
             */
            if ($field === 'butuh_rias') {
                if (
                    (bool) $ruleValue
                    !==
                    (bool) ($criteria[$field] ?? false)
                ) {
                    return false;
                }

                continue;
            }

            /**
             * String dibandingkan tanpa memedulikan kapital
             * dan spasi berlebih.
             */
            if (
                $this->comparisonKey(
                    (string) $ruleValue
                )
                !==
                $this->comparisonKey(
                    (string) ($criteria[$field] ?? '')
                )
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Menghitung berapa kondisi yang diisi pada suatu rule.
     *
     * Nilai maksimal adalah 5.
     */
    private function ruleSpecificity(
        RecommendationRule $rule
    ): int {
        return collect(self::CONDITION_FIELDS)
            ->filter(function (
                string $field
            ) use ($rule) {
                $value = $rule->getAttribute($field);

                return !is_null($value)
                    && $value !== '';
            })
            ->count();
    }

    /**
     * Mengecek ketersediaan seluruh item di dalam bundle.
     */
    private function checkBundleAvailability(
        ?Bundle $bundle
    ): array {
        if (!$bundle || !$bundle->is_active) {
            return [
                'is_available' => false,
                'total_items' => 0,
                'available_items' => 0,
                'unavailable_items' => 0,
                'required_unavailable_items' => 0,
            ];
        }

        $bundleItems = collect(
            $bundle->bundleItems ?? []
        );

        /**
         * Bundle tanpa isi tidak boleh direkomendasikan.
         */
        if ($bundleItems->isEmpty()) {
            return [
                'is_available' => false,
                'total_items' => 0,
                'available_items' => 0,
                'unavailable_items' => 0,
                'required_unavailable_items' => 0,
            ];
        }

        $availableItems = 0;
        $unavailableItems = 0;
        $requiredUnavailableItems = 0;

        foreach ($bundleItems as $bundleItem) {
            $item = $bundleItem->item;

            $quantity = max(
                1,
                (int) ($bundleItem->quantity ?? 1)
            );

            /**
             * Jika nilai is_required belum ada,
             * item dianggap wajib.
             */
            $isRequired = is_null(
                $bundleItem->is_required
            )
                ? true
                : (bool) $bundleItem->is_required;

            $itemIsAvailable = $this->itemIsAvailable(
                $item,
                $quantity
            );

            if ($itemIsAvailable) {
                $availableItems++;
                continue;
            }

            $unavailableItems++;

            if ($isRequired) {
                $requiredUnavailableItems++;
            }
        }

        return [
            /**
             * Bundle tetap tersedia apabila yang habis
             * hanya item opsional.
             */
            'is_available' =>
                $requiredUnavailableItems === 0,

            'total_items' => $bundleItems->count(),

            'available_items' => $availableItems,

            'unavailable_items' => $unavailableItems,

            'required_unavailable_items' =>
                $requiredUnavailableItems,
        ];
    }

    /**
     * Mengecek ketersediaan satu item.
     *
     * Untuk item fisik, pengecekan dilakukan melalui item_variants.
     * Untuk jasa rias, jadwal diperiksa pada proses booking.
     */
    private function itemIsAvailable(
        $item,
        int $requiredQuantity
    ): bool {
        if (!$item) {
            return false;
        }

        /**
         * Mengecek status aktif item jika kolom is_active tersedia.
         */
        if (
            array_key_exists(
                'is_active',
                $item->getAttributes()
            )
            && !$item->is_active
        ) {
            return false;
        }

        $itemType = $this->comparisonKey(
            (string) ($item->item_type ?? '')
        );

        /**
         * Jasa rias tidak membutuhkan stok varian.
         * Ketersediaan waktu rias diverifikasi ketika booking.
         */
        if (
            in_array(
                $itemType,
                [
                    'jasa_rias',
                    'jasa rias',
                    'service',
                    'jasa',
                ],
                true
            )
        ) {
            return true;
        }

        $variants = collect(
            $item->itemVariants ?? []
        );

        /**
         * Minimal harus ada satu varian aktif
         * dengan available_stock yang mencukupi.
         */
        return $variants->contains(
            function ($variant) use ($requiredQuantity) {
                if (!$variant || !$variant->is_active) {
                    return false;
                }

                $availableStock =
                    $variant->available_stock
                    ?? $variant->stock
                    ?? 0;

                return (int) $availableStock
                    >=
                    $requiredQuantity;
            }
        );
    }

    /**
     * Membersihkan pilihan dropdown.
     */
    private function cleanOptions(
        Collection $options
    ): array {
        return $options
            ->map(
                fn ($value) =>
                    $this->normalizeLabel($value)
            )
            ->filter()
            ->unique(
                fn ($value) =>
                    $this->comparisonKey(
                        (string) $value
                    )
            )
            ->sortBy(
                fn ($value) =>
                    $this->comparisonKey(
                        (string) $value
                    )
            )
            ->values()
            ->all();
    }

    /**
     * Membersihkan teks dan spasi.
     */
    private function normalizeLabel(
        $value
    ): ?string {
        if (is_null($value)) {
            return null;
        }

        $normalized = preg_replace(
            '/\s+/u',
            ' ',
            trim((string) $value)
        );

        return $normalized === ''
            ? null
            : $normalized;
    }

    private function normalizeNullableText(
        $value
    ): ?string {
        return $this->normalizeLabel($value);
    }

    private function normalizeRuleCode(
        $value
    ): ?string {
        $value = $this->normalizeLabel($value);

        return $value
            ? Str::upper($value)
            : null;
    }

    /**
     * Menyamakan beberapa kemungkinan penulisan gender.
     */
    private function normalizeGender(
        $value,
        bool $nullable = false
    ): ?string {
        if (
            ($value === null || $value === '')
            && $nullable
        ) {
            return null;
        }

        $key = $this->comparisonKey(
            (string) $value
        );

        return match ($key) {
            'laki laki',
            'laki-laki',
            'pria',
            'male' => 'Laki-laki',

            'perempuan',
            'wanita',
            'female' => 'Perempuan',

            'unisex' => 'Unisex',

            default => $this->normalizeLabel($value),
        };
    }

    /**
     * Menyamakan beberapa kemungkinan kategori budget.
     */
    private function normalizeBudget(
        $value,
        bool $nullable = false
    ): ?string {
        if (
            ($value === null || $value === '')
            && $nullable
        ) {
            return null;
        }

        $key = $this->comparisonKey(
            (string) $value
        );

        return match ($key) {
            'rendah',
            'hemat',
            'low' => 'Rendah',

            'sedang',
            'menengah',
            'medium' => 'Sedang',

            'tinggi',
            'premium',
            'high' => 'Tinggi',

            default => $this->normalizeLabel($value),
        };
    }

    /**
     * Menormalkan nilai Ya/Tidak menjadi boolean.
     */
    private function normalizeBoolean(
        $value,
        bool $nullable
    ): ?bool {
        if (
            ($value === null || $value === '')
            && $nullable
        ) {
            return null;
        }

        if (is_bool($value)) {
            return $value;
        }

        return in_array(
            $this->comparisonKey(
                (string) $value
            ),
            [
                '1',
                'true',
                'ya',
                'yes',
                'y',
            ],
            true
        );
    }

    /**
     * Membuat nilai pembanding yang konsisten.
     */
    private function comparisonKey(
        string $value
    ): string {
        $value = Str::lower(trim($value));

        $value = preg_replace(
            '/\s+/u',
            ' ',
            $value
        ) ?? $value;

        return $value;
    }

    /**
     * Skor menunjukkan jumlah kondisi rule yang cocok.
     */
    private function formatSpecificityScore(
        int $specificity
    ): string {
        return $specificity . '/5';
    }

    /**
     * Mengecek keunikan kode rule.
     */
    private function ruleCodeExists(
        string $ruleCode,
        ?int $ignoreId = null
    ): bool {
        return RecommendationRule::query()
            ->where('rule_code', $ruleCode)
            ->when(
                $ignoreId,
                function ($query) use ($ignoreId) {
                    $query->where(
                        'id',
                        '!=',
                        $ignoreId
                    );
                }
            )
            ->exists();
    }
}
