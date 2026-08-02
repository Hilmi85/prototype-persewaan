<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecommendationRequest;
use App\Services\RuleBasedRecommendationService;

class RecommendationController extends Controller
{
    public function __construct(
        private readonly RuleBasedRecommendationService $recommendationService
    ) {}

    /**
     * Menampilkan halaman form rekomendasi.
     */
    public function index()
    {
        return view(
            'customer.recommendation',
            $this->recommendationService->formOptions()
        );
    }

    /**
     * Memproses rekomendasi paket.
     */
    public function recommend(RecommendationRequest $request)
    {
        $result = $this->recommendationService
            ->evaluateRecommendation($request->validated());
        $history = $this->recommendationService->recordHistory($result);

        session()->put([
            'recommendation_input' => $result['criteria'],
            'recommendation_history_id' => $history?->id,
            'recommended_bundle_id' => $result['recommendedPackageId'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => $result['recommendedPackageId'] !== null,
                'data' => [
                    'matchedRule' => $result['matchedRule'],
                    'recommendedPackageId' => $result['recommendedPackageId'],
                    'recommendedPackageName' => $result['recommendedPackageName'],
                    'reason' => $result['reason'],
                    'normalizedInput' => $result['inputNormalized'],
                    'status' => $result['status'],
                    'isAvailable' => $result['isAvailable'],
                ],
            ], $result['recommendedPackageId'] ? 200 : 422);
        }

        return view(
            'customer.recommendation-result',
            array_merge($result, ['recommendationHistory' => $history])
        );
    }
}
