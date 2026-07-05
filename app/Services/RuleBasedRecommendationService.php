<?php

namespace App\Services;

use App\Models\Bundle;
use App\Models\RecommendationRule;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class RuleBasedRecommendationService
{
    public function formOptions(): array
    {
        $bundles = Bundle::query()->where('is_active', true)->get();
        $rules = RecommendationRule::query()->where('is_active', true)->get();

        return [
            'jenisAcaraOptions' => $this->cleanOptions(
                collect(['Pernikahan', 'Lamaran', 'Wisuda', 'Photoshoot', 'Acara Adat'])
                    ->merge($bundles->pluck('jenis_acara'))
                    ->merge($rules->pluck('jenis_acara'))
            ),
            'kategoriAdatOptions' => $this->cleanOptions(
                collect(['Jawa', 'Sunda', 'Bali', 'Minang', 'Modern'])
                    ->merge($bundles->pluck('kategori_adat'))
                    ->merge($rules->pluck('kategori_adat'))
            ),
            'genderOptions' => $this->cleanOptions(
                collect(['Laki-laki', 'Perempuan', 'Unisex'])
                    ->merge($bundles->pluck('gender'))
                    ->merge($rules->pluck('gender'))
            ),
            'budgetOptions' => $this->cleanOptions(
                collect(['Rendah', 'Sedang', 'Tinggi'])
                    ->merge($bundles->pluck('budget_category'))
                    ->merge($rules->pluck('budget'))
            ),
        ];
    }

    public function normalizeCriteria(array $criteria): array
    {
        $criteria['jenis_acara'] = $this->normalizeDisplayValue($criteria['jenis_acara'] ?? null);
        $criteria['kategori_adat'] = $this->normalizeDisplayValue($criteria['kategori_adat'] ?? null);
        $criteria['gender'] = $this->normalizeDisplayValue($criteria['gender'] ?? null);
        $criteria['budget'] = $this->normalizeDisplayValue($criteria['budget_category'] ?? $criteria['budget'] ?? null);
        $criteria['butuh_rias'] = $this->normalizeBoolean($criteria['butuh_rias'] ?? false);

        return $criteria;
    }

    public function findRecommendation(array $criteria): array
    {
        $criteria = $this->normalizeCriteria($criteria);

        $selectedRule = $this->findMatchingRule($criteria);
        $bundle = $selectedRule?->bundle;
        $matchType = $selectedRule ? 'rule' : null;
        $matchScore = $selectedRule ? $this->ruleScore($selectedRule, $criteria) : 0;

        if (!$bundle) {
            $bundle = $this->findMatchingBundle($criteria);
            $matchType = $bundle ? 'bundle' : null;
            $matchScore = $bundle ? $this->bundleScore($bundle, $criteria) : 0;
        }

        if ($bundle) {
            $bundle->loadMissing(['bundleItems.item.category', 'bundleItems.item.itemVariants']);
        }

        $customBundle = Bundle::with(['bundleItems.item.category', 'bundleItems.item.itemVariants'])
            ->where('is_active', true)
            ->where('is_custom', true)
            ->orderBy('price')
            ->first();

        if (!$bundle && $customBundle) {
            $matchType = 'custom_fallback';
            $matchScore = $this->bundleScore($customBundle, $criteria);
        }

        $emergencyBundle = null;

        if (!$bundle && !$customBundle) {
            $emergencyBundle = Bundle::with(['bundleItems.item.category', 'bundleItems.item.itemVariants'])
                ->where('is_active', true)
                ->orderBy('price')
                ->first();

            if ($emergencyBundle) {
                $matchType = 'emergency_fallback';
                $matchScore = $this->bundleScore($emergencyBundle, $criteria);
            }
        }

        $displayBundle = $bundle ?? $customBundle ?? $emergencyBundle;

        return [
            'bundle' => $bundle ?? $emergencyBundle,
            'selectedRule' => $selectedRule,
            'customBundle' => $customBundle,
            'alternativeBundles' => $this->alternativeBundles($criteria, $displayBundle?->id),
            'availabilitySummary' => $displayBundle ? $this->availabilitySummary($displayBundle) : null,
            'matchType' => $matchType,
            'matchScore' => $matchScore,
        ];
    }

    public function findMatchingRule(array $criteria): ?RecommendationRule
    {
        $criteria = $this->normalizeCriteria($criteria);

        return RecommendationRule::with(['bundle.bundleItems.item.category', 'bundle.bundleItems.item.itemVariants'])
            ->where('is_active', true)
            ->whereHas('bundle', fn ($query) => $query->where('is_active', true))
            ->get()
            ->filter(fn (RecommendationRule $rule) => $this->ruleMatches($rule, $criteria))
            ->sort(function (RecommendationRule $a, RecommendationRule $b) use ($criteria) {
                $priorityCompare = $a->priority <=> $b->priority;

                if ($priorityCompare !== 0) {
                    return $priorityCompare;
                }

                $scoreCompare = $this->ruleScore($b, $criteria) <=> $this->ruleScore($a, $criteria);

                if ($scoreCompare !== 0) {
                    return $scoreCompare;
                }

                return $a->id <=> $b->id;
            })
            ->first();
    }

    public function findMatchingBundle(array $criteria): ?Bundle
    {
        $criteria = $this->normalizeCriteria($criteria);

        $bundles = Bundle::with(['bundleItems.item.category', 'bundleItems.item.itemVariants'])
            ->where('is_active', true)
            ->where('is_custom', false)
            ->get();

        $strictBundle = $bundles
            ->filter(fn (Bundle $bundle) => $this->bundleStrictlyMatches($bundle, $criteria))
            ->sort(function (Bundle $a, Bundle $b) use ($criteria) {
                $scoreCompare = $this->bundleScore($b, $criteria) <=> $this->bundleScore($a, $criteria);

                if ($scoreCompare !== 0) {
                    return $scoreCompare;
                }

                $priceCompare = (float) $a->price <=> (float) $b->price;

                if ($priceCompare !== 0) {
                    return $priceCompare;
                }

                return $a->id <=> $b->id;
            })
            ->first();

        if ($strictBundle) {
            return $strictBundle;
        }

        return $bundles
            ->map(function (Bundle $bundle) use ($criteria) {
                $bundle->recommendation_score = $this->bundleScore($bundle, $criteria);

                return $bundle;
            })
            ->filter(fn (Bundle $bundle) => $bundle->recommendation_score > 0)
            ->sort(function (Bundle $a, Bundle $b) {
                $scoreCompare = $b->recommendation_score <=> $a->recommendation_score;

                if ($scoreCompare !== 0) {
                    return $scoreCompare;
                }

                $priceCompare = (float) $a->price <=> (float) $b->price;

                if ($priceCompare !== 0) {
                    return $priceCompare;
                }

                return $a->id <=> $b->id;
            })
            ->first();
    }

    public function alternativeBundles(array $criteria, ?int $excludeBundleId = null): Collection
    {
        $criteria = $this->normalizeCriteria($criteria);

        return Bundle::with(['bundleItems.item.category', 'bundleItems.item.itemVariants'])
            ->where('is_active', true)
            ->when($excludeBundleId, fn ($query) => $query->where('id', '!=', $excludeBundleId))
            ->get()
            ->map(function (Bundle $bundle) use ($criteria) {
                $bundle->recommendation_score = $this->bundleScore($bundle, $criteria);

                return $bundle;
            })
            ->filter(fn (Bundle $bundle) => $bundle->recommendation_score > 0 || $bundle->is_custom)
            ->sort(function (Bundle $a, Bundle $b) {
                $scoreCompare = $b->recommendation_score <=> $a->recommendation_score;

                if ($scoreCompare !== 0) {
                    return $scoreCompare;
                }

                $customCompare = (int) $a->is_custom <=> (int) $b->is_custom;

                if ($customCompare !== 0) {
                    return $customCompare;
                }

                $priceCompare = (float) $a->price <=> (float) $b->price;

                if ($priceCompare !== 0) {
                    return $priceCompare;
                }

                return $a->id <=> $b->id;
            })
            ->take(4)
            ->values();
    }

    public function ruleMatches(RecommendationRule $rule, array $criteria): bool
    {
        $criteria = $this->normalizeCriteria($criteria);

        if (!$this->fieldMatches($rule->jenis_acara, $criteria['jenis_acara'] ?? null)) {
            return false;
        }

        if (!$this->fieldMatches($rule->kategori_adat, $criteria['kategori_adat'] ?? null)) {
            return false;
        }

        if (!$this->genderMatches($rule->gender, $criteria['gender'] ?? null)) {
            return false;
        }

        if (!is_null($rule->butuh_rias) && $this->normalizeBoolean($rule->butuh_rias) !== $this->normalizeBoolean($criteria['butuh_rias'] ?? false)) {
            return false;
        }

        if (!$this->fieldMatches($rule->budget, $criteria['budget'] ?? null)) {
            return false;
        }

        return (bool) $rule->bundle;
    }

    public function availabilitySummary(Bundle $bundle): array
    {
        $bundle->loadMissing(['bundleItems.item.itemVariants']);

        $items = $bundle->bundleItems->map(function ($bundleItem) {
            $item = $bundleItem->item;
            $availableVariants = $item
                ? $item->itemVariants
                    ->where('is_active', true)
                    ->where('available_stock', '>', 0)
                    ->values()
                : collect();

            return [
                'bundle_item' => $bundleItem,
                'item' => $item,
                'available_variants' => $availableVariants,
                'is_available' => $availableVariants->isNotEmpty(),
            ];
        });

        return [
            'total_items' => $items->count(),
            'available_items' => $items->where('is_available', true)->count(),
            'unavailable_items' => $items->where('is_available', false)->count(),
            'items' => $items,
        ];
    }

    public function buildRuleCode(array $data, ?int $ignoreId = null): string
    {
        $base = collect([
            'RULE',
            $data['jenis_acara'] ?? null,
            $data['kategori_adat'] ?? null,
            $data['gender'] ?? null,
            array_key_exists('butuh_rias', $data) && !is_null($data['butuh_rias'])
                ? ($this->normalizeBoolean($data['butuh_rias']) ? 'RIAS' : 'TANPA-RIAS')
                : null,
            $data['budget'] ?? null,
            $data['priority'] ?? null,
        ])->filter(fn ($value) => filled($value))
            ->map(fn ($value) => Str::upper(Str::slug((string) $value, '-')))
            ->implode('-');

        $base = $base ?: 'RULE';
        $code = $base;
        $counter = 1;

        while (RecommendationRule::where('rule_code', $code)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $code = $base . '-' . $counter;
            $counter++;
        }

        return $code;
    }

    private function bundleStrictlyMatches(Bundle $bundle, array $criteria): bool
    {
        return $this->fieldMatches($bundle->jenis_acara, $criteria['jenis_acara'] ?? null)
            && $this->fieldMatches($bundle->kategori_adat, $criteria['kategori_adat'] ?? null)
            && $this->genderMatches($bundle->gender, $criteria['gender'] ?? null)
            && (is_null($bundle->butuh_rias) || $this->normalizeBoolean($bundle->butuh_rias) === $this->normalizeBoolean($criteria['butuh_rias'] ?? false))
            && $this->fieldMatches($bundle->budget_category, $criteria['budget'] ?? null);
    }

    private function ruleScore(RecommendationRule $rule, array $criteria): int
    {
        $score = 0;
        $score += $this->scoreField($rule->jenis_acara, $criteria['jenis_acara'] ?? null, 28);
        $score += $this->scoreField($rule->kategori_adat, $criteria['kategori_adat'] ?? null, 24);
        $score += $this->scoreGender($rule->gender, $criteria['gender'] ?? null, 18);
        $score += is_null($rule->butuh_rias) ? 4 : ($this->normalizeBoolean($rule->butuh_rias) === $this->normalizeBoolean($criteria['butuh_rias'] ?? false) ? 16 : 0);
        $score += $this->scoreField($rule->budget, $criteria['budget'] ?? null, 14);

        return $score;
    }

    private function bundleScore(Bundle $bundle, array $criteria): int
    {
        $score = 0;
        $score += $this->scoreField($bundle->jenis_acara, $criteria['jenis_acara'] ?? null, 28);
        $score += $this->scoreField($bundle->kategori_adat, $criteria['kategori_adat'] ?? null, 24);
        $score += $this->scoreGender($bundle->gender, $criteria['gender'] ?? null, 18);
        $score += is_null($bundle->butuh_rias) ? 4 : ($this->normalizeBoolean($bundle->butuh_rias) === $this->normalizeBoolean($criteria['butuh_rias'] ?? false) ? 16 : 0);
        $score += $this->scoreField($bundle->budget_category, $criteria['budget'] ?? null, 14);
        $score += $bundle->is_custom ? 2 : 0;

        return $score;
    }

    private function scoreField(mixed $storedValue, mixed $inputValue, int $exactScore): int
    {
        if (!filled($storedValue)) {
            return 4;
        }

        if ($this->fieldMatches($storedValue, $inputValue)) {
            return $exactScore;
        }

        return 0;
    }

    private function scoreGender(mixed $storedGender, mixed $inputGender, int $exactScore): int
    {
        if (!filled($storedGender)) {
            return 4;
        }

        if ($this->genderMatches($storedGender, $inputGender)) {
            return $exactScore;
        }

        return 0;
    }

    private function fieldMatches(mixed $storedValue, mixed $inputValue): bool
    {
        if (!filled($storedValue)) {
            return true;
        }

        if (!filled($inputValue)) {
            return false;
        }

        $stored = $this->normalizeComparable($storedValue);
        $input = $this->normalizeComparable($inputValue);

        if ($stored === $input) {
            return true;
        }

        if (Str::length($stored) >= 4 && Str::length($input) >= 4) {
            return Str::contains($stored, $input) || Str::contains($input, $stored);
        }

        return false;
    }

    private function genderMatches(mixed $storedGender, mixed $inputGender): bool
    {
        if (!filled($storedGender)) {
            return true;
        }

        $stored = $this->normalizeComparable($storedGender);
        $input = $this->normalizeComparable($inputGender);

        if ($stored === 'unisex' || $stored === 'semua') {
            return true;
        }

        if ($input === 'unisex' || $input === 'semua') {
            return true;
        }

        return $stored === $input;
    }

    private function normalizeBoolean(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1;
        }

        $normalized = $this->normalizeComparable($value);

        return in_array($normalized, ['1', 'true', 'ya', 'yes', 'y', 'butuh-rias', 'butuh-rias-ya', 'dengan-rias'], true);
    }

    private function normalizeDisplayValue(mixed $value): ?string
    {
        if (!filled($value)) {
            return null;
        }

        return Str::of((string) $value)->squish()->toString();
    }

    private function normalizeComparable(mixed $value): string
    {
        return Str::of((string) $value)
            ->lower()
            ->squish()
            ->replace(['_', '/', '\\'], '-')
            ->replace(' ', '-')
            ->replaceMatches('/-+/', '-')
            ->trim('-')
            ->toString();
    }

    private function cleanOptions(Collection $values): Collection
    {
        return $values
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value) => Str::of((string) $value)->squish()->toString())
            ->unique(fn ($value) => $this->normalizeComparable($value))
            ->sort()
            ->values();
    }
}
