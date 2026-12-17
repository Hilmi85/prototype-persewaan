<?php

namespace App\Services;

use App\Models\Bundle;
use App\Models\RecommendationHistory;
use App\Models\RecommendationRule;
use App\Support\ItemOptions;
use App\Support\RentalOptions;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class RuleBasedRecommendationService
{
    private const CONDITION_FIELDS = [
        'jenis_acara',
        'kategori_adat',
        'gender',
        'butuh_rias',
        'budget',
    ];

    private const SPECIFIC_FIELDS = [
        'jenis_acara',
        'kategori_adat',
        'gender',
        'butuh_rias',
    ];

    public function __construct(
        private readonly RentalAvailabilityService $availabilityService
    ) {}

    public function formOptions(): array
    {
        return [
            'jenisAcaraOptions' => RentalOptions::jenisAcara(),
            'kategoriAdatOptions' => RentalOptions::kategoriAdat(),
            'kategoriAdatRelevantEvents' => RentalOptions::kategoriAdatRelevantEvents(),
            'genderOptions' => RentalOptions::gender(),
            'genderRelevantEvents' => RentalOptions::genderRelevantEvents(),
            'butuhRiasRelevantEvents' => RentalOptions::butuhRiasRelevantEvents(),
            'budgetOptions' => RentalOptions::budget(),
            'packageCategoryOptions' => RentalOptions::packageCategories(),
        ];
    }

    public function normalizeCriteria(array $criteria): array
    {
        return RentalOptions::normalizeRecommendationInput($criteria);
    }

    public function normalizeRulePayload(array $payload): array
    {
        $jenisAcara = RentalOptions::canonicalJenisAcara(
            $payload['jenis_acara'] ?? null,
            true
        );
        $kategoriAdat = RentalOptions::canonicalKategoriAdat(
            $payload['kategori_adat'] ?? null,
            true
        );
        $gender = RentalOptions::canonicalGender(
            $payload['gender'] ?? null,
            true
        );
        $butuhRias = RentalOptions::canonicalBoolean(
            $payload['butuh_rias'] ?? null,
            true
        );

        if (! RentalOptions::usesKategoriAdat($jenisAcara)) {
            $kategoriAdat = null;
        }
        if (! RentalOptions::usesGender($jenisAcara)) {
            $gender = null;
        }
        if (! RentalOptions::usesButuhRias($jenisAcara)) {
            $butuhRias = null;
        }

        return [
            'rule_code' => ($code = RentalOptions::nullableText(
                $payload['rule_code'] ?? null
            )) ? Str::upper($code) : null,
            'rule_name' => RentalOptions::nullableText($payload['rule_name'] ?? null),
            'bundle_id' => filled($payload['bundle_id'] ?? null)
                ? (int) $payload['bundle_id']
                : null,
            'jenis_acara' => $jenisAcara,
            'kategori_adat' => $kategoriAdat,
            'gender' => $gender,
            'butuh_rias' => $butuhRias,
            'budget' => RentalOptions::canonicalBudget(
                $payload['budget'] ?? null,
                true
            ),
            'priority' => max(1, (int) ($payload['priority'] ?? 1)),
            'is_active' => RentalOptions::canonicalBoolean(
                $payload['is_active'] ?? true
            ),
            'notes' => RentalOptions::nullableText($payload['notes'] ?? null),
        ];
    }

    /**
     * Urutan keputusan: rule spesifik, rule budget, lalu Paket Custom.
     * Paket dengan item wajib yang stoknya kurang dilewati.
     */
    public function evaluateRecommendation(array $customerInput): array
    {
        $criteria = $this->normalizeCriteria($customerInput);

        $matchedRules = RecommendationRule::query()
            ->active()
            ->whereHas('bundle', fn ($query) => $query->where('is_active', true))
            ->with([
                'bundle.bundleItems.item.itemVariants' => fn ($query) => $query
                    ->where('is_active', true),
            ])
            ->get()
            ->map(function (RecommendationRule $rule): RecommendationRule {
                $rule->setAttribute(
                    'recommendation_conditions',
                    $this->effectiveRuleConditions($rule)
                );

                return $rule;
            })
            ->filter(fn (RecommendationRule $rule) => $this->ruleMatches($rule, $criteria))
            ->map(function (RecommendationRule $rule) use ($criteria): RecommendationRule {
                $conditions = $rule->getAttribute('recommendation_conditions');
                $rule->setAttribute(
                    'recommendation_specificity',
                    count(array_filter($conditions, fn ($value) => $value !== null && $value !== ''))
                );
                $rule->setAttribute(
                    'availability_summary',
                    $this->checkBundleAvailability($rule->bundle, $criteria)
                );

                return $rule;
            })
            ->sort(function (RecommendationRule $left, RecommendationRule $right): int {
                return $this->ruleRank($left) <=> $this->ruleRank($right);
            })
            ->values();

        $availableRules = $matchedRules
            ->filter(fn (RecommendationRule $rule) => (bool) data_get(
                $rule->getAttribute('availability_summary'),
                'is_available',
                false
            ))
            ->values();

        /** @var RecommendationRule|null $selectedRule */
        $selectedRule = $availableRules->first();
        $selectedBundle = $selectedRule?->bundle;

        /*
         * Fallback tidak bergantung pada nama. Jika rule default belum ada,
         * bundle aktif dengan is_custom tetap menjadi safety net.
         */
        if (! $selectedBundle) {
            $selectedBundle = $this->availableCustomBundle($criteria);
        }

        $isCustom = (bool) ($selectedBundle?->is_custom ?? false);
        $status = match (true) {
            ! $selectedBundle => 'unavailable',
            $isCustom => 'custom_fallback',
            $matchedRules->first()?->id !== $selectedRule?->id => 'alternative',
            default => 'recommended',
        };

        $availability = $selectedRule
            ? $selectedRule->getAttribute('availability_summary')
            : ($selectedBundle ? $this->checkBundleAvailability($selectedBundle, $criteria) : null);

        $reason = $this->recommendationReason(
            $selectedRule,
            $selectedBundle,
            $criteria,
            $status
        );

        $alternativeBundles = $availableRules
            ->reject(fn (RecommendationRule $rule) => (int) $rule->bundle_id === (int) $selectedBundle?->id)
            ->unique('bundle_id')
            ->take(4)
            ->map(function (RecommendationRule $rule): ?Bundle {
                $bundle = $rule->bundle;

                if (! $bundle) {
                    return null;
                }

                $bundle->setAttribute('matched_rule_code', $rule->rule_code);
                $bundle->setAttribute('matched_rule_name', $rule->rule_name);
                $bundle->setAttribute(
                    'recommendation_score',
                    $this->formatSpecificityScore(
                        (int) $rule->getAttribute('recommendation_specificity')
                    )
                );

                return $bundle;
            })
            ->filter()
            ->values();

        $normalizedApiInput = [
            'jenisAcara' => $criteria['jenis_acara'],
            'kategoriAdat' => $criteria['kategori_adat'],
            'gender' => $criteria['gender'],
            'butuhRias' => $criteria['butuh_rias'],
            'budget' => $criteria['budget'],
        ];

        return [
            'matchedRule' => $selectedRule?->rule_code
                ?: ($isCustom ? 'DEFAULT_CUSTOM' : null),
            'recommendedPackageId' => $selectedBundle?->id,
            'recommendedPackageName' => $selectedBundle?->bundle_name,
            'packageId' => $selectedBundle?->id,
            'packageName' => $selectedBundle?->bundle_name,
            'reason' => $reason,
            'inputNormalized' => $normalizedApiInput,
            'status' => $status,
            'isAvailable' => (bool) data_get($availability, 'is_available', false),

            /*
             * Compatibility keys untuk Blade lama. Controller dan frontend
             * tidak menjalankan keputusan ulang.
             */
            'bundle' => $selectedBundle && ! $isCustom ? $selectedBundle : null,
            'customBundle' => $isCustom ? $selectedBundle : null,
            'selectedRule' => $selectedRule,
            'alternativeBundles' => $alternativeBundles,
            'availabilitySummary' => $availability,
            'matchType' => $isCustom ? 'custom_fallback' : ($selectedBundle ? 'rule' : null),
            'matchScore' => $selectedRule
                ? $this->formatSpecificityScore(
                    (int) $selectedRule->getAttribute('recommendation_specificity')
                )
                : null,
            'matchedRuleCount' => $matchedRules->count(),
            'unavailableRuleCount' => $matchedRules
                ->filter(fn (RecommendationRule $rule) => ! data_get(
                    $rule->getAttribute('availability_summary'),
                    'is_available',
                    false
                ))
                ->count(),
            'criteria' => $criteria,
        ];
    }

    public function findRecommendation(array $criteria): array
    {
        return $this->evaluateRecommendation($criteria);
    }

    public function recordHistory(array $result): ?RecommendationHistory
    {
        try {
            if (! Schema::hasTable('recommendation_histories')) {
                return null;
            }

            $selectedRule = $result['selectedRule'] ?? null;

            return RecommendationHistory::create([
                'user_id' => Auth::id(),
                'session_id' => session()->getId(),
                'recommendation_rule_id' => $selectedRule?->id,
                'recommended_bundle_id' => $result['recommendedPackageId'] ?? null,
                'matched_rule' => $result['matchedRule'] ?? null,
                'status' => $result['status'] ?? 'unavailable',
                'reason' => $result['reason'] ?? null,
                'input_normalized' => $result['inputNormalized'] ?? [],
                'rental_start' => null,
                'rental_end' => null,
                'quantity' => 1,
                'event_location' => null,
                'customer_notes' => null,
            ]);
        } catch (QueryException $exception) {
            Log::warning('Riwayat rekomendasi gagal disimpan.', [
                'exception' => $exception::class,
            ]);

            return null;
        }
    }

    public function buildRuleCode(array $ruleData, ?int $ignoreId = null): string
    {
        $ruleData = $this->normalizeRulePayload($ruleData);
        $segments = [];

        foreach (self::CONDITION_FIELDS as $field) {
            $value = $ruleData[$field] ?? null;

            if ($value === null || $value === '') {
                continue;
            }

            $segments[] = $field === 'butuh_rias'
                ? 'RIAS-'.($value ? 'YA' : 'TIDAK')
                : Str::upper($field.'-'.$value);
        }

        $baseCode = Str::limit(
            Str::upper(Str::slug(implode('-', $segments ?: ['DEFAULT-CUSTOM']), '_')),
            220,
            ''
        );

        $candidate = $baseCode;
        $counter = 2;

        while (RecommendationRule::query()
            ->where('rule_code', $candidate)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $candidate = Str::limit($baseCode, 210, '').'_'.$counter++;
        }

        return $candidate;
    }

    private function ruleMatches(RecommendationRule $rule, array $criteria): bool
    {
        $conditions = $rule->getAttribute('recommendation_conditions')
            ?? $this->effectiveRuleConditions($rule);

        foreach ($conditions as $field => $ruleValue) {
            if ($ruleValue === null || $ruleValue === '') {
                continue;
            }

            $inputValue = $criteria[$field] ?? null;

            if ($field === 'butuh_rias'
                ? $ruleValue !== $inputValue
                : RentalOptions::key($ruleValue) !== RentalOptions::key($inputValue)) {
                return false;
            }
        }

        return true;
    }

    private function effectiveRuleConditions(RecommendationRule $rule): array
    {
        $event = RentalOptions::canonicalJenisAcara($rule->jenis_acara, true);

        return [
            'jenis_acara' => $event,
            'kategori_adat' => RentalOptions::usesKategoriAdat($event)
                ? RentalOptions::canonicalKategoriAdat($rule->kategori_adat, true)
                : null,
            'gender' => RentalOptions::usesGender($event)
                ? RentalOptions::canonicalGender($rule->gender, true)
                : null,
            'butuh_rias' => RentalOptions::usesButuhRias($event)
                ? RentalOptions::canonicalBoolean($rule->butuh_rias, true)
                : null,
            'budget' => RentalOptions::canonicalBudget($rule->budget, true),
        ];
    }

    private function ruleRank(RecommendationRule $rule): array
    {
        $conditions = $rule->getAttribute('recommendation_conditions') ?? [];
        $specificCount = count(array_filter(
            array_intersect_key($conditions, array_flip(self::SPECIFIC_FIELDS)),
            fn ($value) => $value !== null && $value !== ''
        ));
        $tier = $specificCount > 0
            ? 1
            : (($conditions['budget'] ?? null) !== null ? 2 : 3);

        return [
            $tier,
            -(int) $rule->getAttribute('recommendation_specificity'),
            (int) $rule->priority,
            (int) $rule->id,
        ];
    }

    private function checkBundleAvailability(?Bundle $bundle, array $criteria): array
    {
        if (! $bundle || ! $bundle->is_active || $bundle->trashed()) {
            return $this->unavailableSummary('Paket tidak aktif atau sudah dihapus.');
        }

        $bundleItems = collect($bundle->bundleItems ?? []);

        if ($bundleItems->isEmpty()) {
            return $this->unavailableSummary('Isi paket belum dikonfigurasi.');
        }

        $quantityMultiplier = max(1, (int) ($criteria['jumlah'] ?? 1));
        $details = [];
        $availableItems = 0;
        $requiredUnavailableItems = 0;

        foreach ($bundleItems as $bundleItem) {
            $item = $bundleItem->item;
            $requiredQuantity = max(1, (int) $bundleItem->quantity) * $quantityMultiplier;
            $required = $bundleItem->is_required === null
                ? true
                : (bool) $bundleItem->is_required;
            $availability = $this->itemAvailability($item, $requiredQuantity, $criteria);
            $isAvailable = $availability['is_available'];

            if ($isAvailable) {
                $availableItems++;
            } elseif ($required) {
                $requiredUnavailableItems++;
            }

            $details[] = array_merge($availability, [
                'item_id' => $item?->id,
                'item_name' => $item?->name,
                'required_quantity' => $requiredQuantity,
                'is_required' => $required,
            ]);
        }

        return [
            'is_available' => $requiredUnavailableItems === 0,
            'total_items' => $bundleItems->count(),
            'available_items' => $availableItems,
            'unavailable_items' => $bundleItems->count() - $availableItems,
            'required_unavailable_items' => $requiredUnavailableItems,
            'rental_start' => $criteria['tanggal_mulai_sewa'] ?? null,
            'rental_end' => $criteria['tanggal_selesai_sewa'] ?? null,
            'details' => $details,
        ];
    }

    private function itemAvailability(mixed $item, int $requiredQuantity, array $criteria): array
    {
        if (! $item || ! $item->is_active || $item->trashed()) {
            return ['is_available' => false, 'reason' => 'Item tidak aktif.'];
        }

        if ($this->isService($item->item_type)) {
            return ['is_available' => true, 'reason' => 'Layanan aktif.'];
        }

        $start = $criteria['tanggal_mulai_sewa'] ?? null;
        $end = $criteria['tanggal_selesai_sewa'] ?? null;

        foreach (collect($item->itemVariants ?? [])->where('is_active', true) as $variant) {
            if (! $start || ! $end) {
                $available = min((int) $variant->stock, (int) $variant->available_stock);
            } else {
                $available = (int) $this->availabilityService
                    ->availability($variant, $start, $end)['available_stock'];
            }

            if ($available >= $requiredQuantity) {
                return [
                    'is_available' => true,
                    'reason' => $start && $end
                        ? 'Tersedia pada tanggal yang dipilih.'
                        : 'Stok tersedia untuk pemeriksaan awal.',
                    'available_stock' => $available,
                    'variant_id' => $variant->id,
                ];
            }
        }

        return [
            'is_available' => false,
            'reason' => $start && $end
                ? 'Stok tidak mencukupi pada tanggal yang dipilih.'
                : 'Stok paket saat ini tidak mencukupi.',
            'available_stock' => 0,
        ];
    }

    private function availableCustomBundle(array $criteria): ?Bundle
    {
        return Bundle::query()
            ->where('is_custom', true)
            ->where('is_active', true)
            ->with([
                'bundleItems.item.itemVariants' => fn ($query) => $query
                    ->where('is_active', true),
            ])
            ->orderBy('id')
            ->get()
            ->first(fn (Bundle $bundle) => $this->checkBundleAvailability(
                $bundle,
                $criteria
            )['is_available']);
    }

    private function recommendationReason(
        ?RecommendationRule $rule,
        ?Bundle $bundle,
        array $criteria,
        string $status
    ): string {
        if (! $bundle) {
            return 'Tidak ada paket aktif dengan stok yang tersedia.';
        }

        if (! $rule) {
            return 'Tidak ada rule spesifik atau budget yang tersedia; sistem mengarahkan kebutuhan ke Paket Custom.';
        }

        $conditions = $rule->getAttribute('recommendation_conditions') ?? [];
        $hasConditions = collect($conditions)
            ->contains(fn ($value) => $value !== null && $value !== '');

        if ($status === 'custom_fallback' && ! $hasConditions) {
            return 'Tidak ada rule spesifik atau budget yang tersedia; sistem mengarahkan kebutuhan ke Paket Custom.';
        }

        $parts = [];

        if ($conditions['jenis_acara'] ?? null) {
            $parts[] = 'jenis acara '.$criteria['jenis_acara'];
        }
        if ($conditions['kategori_adat'] ?? null) {
            $parts[] = 'adat '.$criteria['kategori_adat'];
        }
        if ($conditions['gender'] ?? null) {
            $parts[] = 'gender '.$criteria['gender'];
        }
        if (($conditions['butuh_rias'] ?? null) !== null) {
            $parts[] = $criteria['butuh_rias']
                ? 'membutuhkan rias'
                : 'tidak membutuhkan rias';
        }
        if ($conditions['budget'] ?? null) {
            $parts[] = 'budget '.$criteria['budget'];
        }

        $prefix = $status === 'alternative'
            ? 'Paket utama tidak tersedia; alternatif dipilih karena '
            : 'Direkomendasikan karena ';

        return $prefix.implode(', ', $parts).'.';
    }

    private function isService(?string $itemType): bool
    {
        return ItemOptions::isService($itemType);
    }

    private function unavailableSummary(string $reason): array
    {
        return [
            'is_available' => false,
            'total_items' => 0,
            'available_items' => 0,
            'unavailable_items' => 0,
            'required_unavailable_items' => 0,
            'reason' => $reason,
            'details' => [],
        ];
    }

    private function formatSpecificityScore(int $specificity): string
    {
        return $specificity.'/5';
    }
}
