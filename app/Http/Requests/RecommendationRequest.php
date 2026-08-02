<?php

namespace App\Http\Requests;

use App\Support\RentalOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecommendationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(
            RentalOptions::normalizeRecommendationInput($this->all())
        );
    }

    public function rules(): array
    {
        return [
            'jenis_acara' => [
                'required',
                Rule::in(RentalOptions::jenisAcara()),
            ],
            'kategori_adat' => [
                'required',
                Rule::in(RentalOptions::kategoriAdat()),
            ],
            'gender' => [
                'required',
                Rule::in(RentalOptions::gender()),
            ],
            'butuh_rias' => [
                'required',
                'boolean',
            ],
            'budget' => [
                'required',
                Rule::in(RentalOptions::budget()),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis_acara.required' => 'Jenis acara wajib dipilih.',
            'jenis_acara.in' => 'Jenis acara tidak tersedia pada sistem.',
            'kategori_adat.required' => 'Kategori adat wajib dipilih.',
            'kategori_adat.in' => 'Kategori adat tidak valid.',
            'gender.required' => 'Gender wajib dipilih.',
            'gender.in' => 'Pilihan gender tidak valid.',
            'butuh_rias.required' => 'Kebutuhan rias wajib dipilih.',
            'butuh_rias.boolean' => 'Pilihan kebutuhan rias tidak valid.',
            'budget.required' => 'Kategori budget wajib dipilih.',
            'budget.in' => 'Kategori budget tidak valid.',
        ];
    }
}
