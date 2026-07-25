<?php

namespace App\Http\Controllers;

use App\Services\RuleBasedRecommendationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RecommendationController extends Controller
{
    public function __construct(
        private readonly RuleBasedRecommendationService $recommendationService
    ) {
    }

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
    public function recommend(Request $request)
    {
        /**
         * Pilihan valid diambil dari service agar customer
         * tidak dapat mengirim nilai sembarang.
         */
        $options = $this->recommendationService->formOptions();

        $validated = $request->validate(
            [
                'jenis_acara' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::in(
                        $options['jenisAcaraOptions']
                    ),
                ],

                'kategori_adat' => [
                    'required',
                    'string',
                    'max:255',
                    Rule::in(
                        $options['kategoriAdatOptions']
                    ),
                ],

                'gender' => [
                    'required',
                    'string',
                    Rule::in(
                        $options['genderOptions']
                    ),
                ],

                'butuh_rias' => [
                    'required',
                    Rule::in([
                        '0',
                        '1',
                        0,
                        1,
                    ]),
                ],

                'budget' => [
                    'required',
                    'string',
                    Rule::in(
                        $options['budgetOptions']
                    ),
                ],
            ],
            [
                'jenis_acara.required' =>
                    'Jenis acara wajib dipilih.',

                'jenis_acara.in' =>
                    'Jenis acara tidak tersedia pada sistem.',

                'kategori_adat.required' =>
                    'Kategori adat wajib dipilih.',

                'kategori_adat.in' =>
                    'Kategori adat tidak tersedia pada sistem.',

                'gender.required' =>
                    'Gender wajib dipilih.',

                'gender.in' =>
                    'Pilihan gender tidak valid.',

                'butuh_rias.required' =>
                    'Kebutuhan rias wajib dipilih.',

                'butuh_rias.in' =>
                    'Pilihan kebutuhan rias tidak valid.',

                'budget.required' =>
                    'Budget wajib dipilih.',

                'budget.in' =>
                    'Kategori budget tidak valid.',
            ]
        );

        $criteria =
            $this->recommendationService
                ->normalizeCriteria($validated);

        $result =
            $this->recommendationService
                ->findRecommendation($criteria);

        return view(
            'customer.recommendation-result',
            array_merge(
                $result,
                [
                    'criteria' => $criteria,
                ]
            )
        );
    }
}
