<?php

namespace App\Http\Requests;

use App\Models\Bundle;
use App\Models\Item;
use App\Support\ItemOptions;
use App\Support\MakeupServiceOptions;
use App\Support\RentalOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $jenisAcara = RentalOptions::canonicalJenisAcara(
            $this->input('jenis_acara'),
            true
        );
        $kategoriAdat = RentalOptions::canonicalKategoriAdat(
            $this->input('kategori_adat'),
            true
        );
        if ($jenisAcara && ! RentalOptions::usesKategoriAdat($jenisAcara)) {
            $kategoriAdat = 'Tidak Ada';
        }
        $gender = RentalOptions::canonicalGender(
            $this->input('gender'),
            true
        );
        if ($jenisAcara && ! RentalOptions::usesGender($jenisAcara)) {
            $gender = 'Tidak Ditentukan';
        }
        $butuhRias = RentalOptions::canonicalBoolean(
            $this->input('butuh_rias'),
            true
        );
        if ($this->checkoutContainsService()) {
            $butuhRias = true;
        } elseif ($jenisAcara && ! RentalOptions::usesButuhRias($jenisAcara)) {
            $butuhRias = false;
        }

        $this->merge([
            'fullname' => RentalOptions::nullableText($this->input('fullname')),
            'email' => RentalOptions::nullableText($this->input('email')),
            'phone' => RentalOptions::nullableText($this->input('phone')),
            'address' => RentalOptions::nullableText($this->input('address')),
            'jenis_acara' => $jenisAcara,
            'kategori_adat' => $kategoriAdat,
            'gender' => $gender,
            'butuh_rias' => $butuhRias,
            'budget' => RentalOptions::canonicalBudget(
                $this->input('budget'),
                true
            ),
            'quantity' => max(1, (int) $this->input('quantity', 1)),
            'event_location' => RentalOptions::nullableText(
                $this->route('bundle')
                    ? $this->input('event_location', $this->input('address'))
                    : $this->input('event_location')
            ),
            'notes' => RentalOptions::nullableText($this->input('notes')),
            'service_date' => $this->input(
                'service_date',
                $this->input('makeup_date')
            ),
            'service_time' => RentalOptions::nullableText(
                $this->input('service_time')
            ),
            'service_people_count' => max(
                1,
                (int) $this->input(
                    'service_people_count',
                    $this->input('quantity', 1)
                )
            ),
            'service_location_type' => MakeupServiceOptions::canonicalLocationType(
                $this->input('service_location_type')
            ),
            'service_location_address' => RentalOptions::nullableText(
                $this->input('service_location_address')
            ),
        ]);
    }

    public function rules(): array
    {
        $requiresRentalPeriod = $this->requiresRentalPeriod();
        $requiresBundleServiceSchedule = $this->requiresBundleServiceSchedule();
        $eventDateRules = [
            'required',
            'date',
            'after_or_equal:today',
        ];

        if ($requiresRentalPeriod) {
            $eventDateRules[] = 'after_or_equal:rental_start';
            $eventDateRules[] = 'before_or_equal:rental_end';
        }

        return [
            'checkout_token' => ['required', 'string', 'max:100'],
            'fullname' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
            'event_location' => [
                Rule::requiredIf(! $this->route('bundle')),
                'nullable',
                'string',
                'max:2000',
            ],
            'jenis_acara' => ['required', Rule::in(RentalOptions::jenisAcara())],
            'kategori_adat' => [
                Rule::requiredIf(
                    RentalOptions::usesKategoriAdat($this->input('jenis_acara'))
                ),
                'nullable',
                Rule::in(RentalOptions::kategoriAdat()),
            ],
            'gender' => [
                Rule::requiredIf(
                    RentalOptions::usesGender($this->input('jenis_acara'))
                ),
                'nullable',
                Rule::in(RentalOptions::gender()),
            ],
            'butuh_rias' => [
                Rule::requiredIf(
                    RentalOptions::usesButuhRias($this->input('jenis_acara'))
                ),
                'nullable',
                'boolean',
            ],
            'budget' => ['required', Rule::in(RentalOptions::budget())],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'payment_method' => ['required', Rule::in(['tunai', 'qris'])],
            'event_date' => $eventDateRules,
            'rental_start' => [
                Rule::requiredIf($requiresRentalPeriod),
                'nullable',
                'date',
                'after_or_equal:today',
            ],
            'rental_end' => [
                Rule::requiredIf($requiresRentalPeriod),
                'nullable',
                'date',
                'after_or_equal:rental_start',
            ],
            'makeup_date' => [
                'nullable',
                'date',
                'after_or_equal:today',
                'before_or_equal:event_date',
            ],
            'service_date' => [
                Rule::requiredIf($requiresBundleServiceSchedule),
                'nullable',
                'date',
                'after_or_equal:today',
                'before_or_equal:event_date',
            ],
            'service_time' => [
                Rule::requiredIf($requiresBundleServiceSchedule),
                'nullable',
                'date_format:H:i',
            ],
            'service_people_count' => [
                Rule::requiredIf($requiresBundleServiceSchedule),
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
            'service_location_type' => [
                Rule::requiredIf($requiresBundleServiceSchedule),
                'nullable',
                Rule::in(array_keys(MakeupServiceOptions::locationTypes())),
            ],
            'service_location_address' => [
                Rule::requiredIf(
                    $requiresBundleServiceSchedule
                    && $this->input('service_location_type')
                        === MakeupServiceOptions::LOCATION_CUSTOMER
                ),
                'nullable',
                'string',
                'max:2000',
            ],
            'agree_terms' => ['accepted'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'bundle_variants' => ['nullable', 'array'],
            'bundle_variants.*' => ['nullable', 'integer', 'exists:item_variants,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'checkout_token.required' => 'Sesi checkout tidak valid. Muat ulang halaman checkout.',
            'fullname.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor WhatsApp/HP wajib diisi.',
            'jenis_acara.required' => 'Jenis acara wajib dipilih.',
            'jenis_acara.in' => 'Jenis acara tidak valid.',
            'kategori_adat.required' => 'Kategori adat wajib dipilih untuk jenis acara tersebut.',
            'gender.required' => 'Gender wajib dipilih untuk jenis acara tersebut.',
            'budget.required' => 'Kategori budget wajib dipilih.',
            'butuh_rias.required' => 'Kebutuhan rias wajib dipilih untuk jenis acara tersebut.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'event_date.required' => 'Tanggal acara wajib diisi.',
            'event_date.before_or_equal' => 'Tanggal acara harus berada dalam rentang sewa.',
            'event_location.required' => 'Lokasi acara wajib diisi.',
            'rental_start.required' => 'Tanggal mulai sewa wajib diisi.',
            'rental_start.after_or_equal' => 'Tanggal mulai sewa tidak boleh sudah lewat.',
            'rental_end.required' => 'Tanggal selesai sewa wajib diisi.',
            'rental_end.after_or_equal' => 'Tanggal selesai sewa tidak boleh sebelum tanggal mulai.',
            'service_date.required' => 'Tanggal rias wajib dipilih untuk paket yang memiliki jasa rias.',
            'service_date.before_or_equal' => 'Tanggal rias tidak boleh melewati tanggal acara.',
            'service_time.required' => 'Jam mulai rias wajib dipilih.',
            'service_people_count.required' => 'Jumlah orang yang dirias wajib diisi.',
            'service_location_type.required' => 'Lokasi layanan rias wajib dipilih.',
            'service_location_address.required' => 'Alamat lokasi rias wajib diisi untuk layanan di lokasi customer.',
            'agree_terms.accepted' => 'Anda wajib menyetujui ketentuan pesanan.',
        ];
    }

    private function requiresRentalPeriod(): bool
    {
        $bundle = $this->route('bundle');
        if ($bundle instanceof Bundle) {
            return $bundle->bundleItems()
                ->whereHas(
                    'item',
                    fn ($query) => $query->whereNotIn(
                        'item_type',
                        ItemOptions::serviceDatabaseValues()
                    )
                )
                ->exists();
        }

        $itemIds = collect(session('cart', []))
            ->pluck('item_id')
            ->filter()
            ->unique()
            ->values();

        return $itemIds->isNotEmpty()
            && Item::query()
                ->whereIn('id', $itemIds)
                ->whereNotIn(
                    'item_type',
                    ItemOptions::serviceDatabaseValues()
                )
                ->exists();
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            if ($this->route('bundle') || ! $this->input('event_date')) {
                return;
            }

            $latestServiceDate = collect(session('cart', []))
                ->pluck('service_date')
                ->filter()
                ->sort()
                ->last();

            if ($latestServiceDate
                && $latestServiceDate > $this->input('event_date')) {
                $validator->errors()->add(
                    'event_date',
                    'Tanggal acara tidak boleh lebih awal dari jadwal jasa rias di keranjang.'
                );
            }
        });
    }

    private function requiresBundleServiceSchedule(): bool
    {
        $bundle = $this->route('bundle');

        return $bundle instanceof Bundle
            && $this->checkoutContainsService();
    }

    private function checkoutContainsService(): bool
    {
        $bundle = $this->route('bundle');
        if ($bundle instanceof Bundle) {
            return $bundle->bundleItems()
                ->whereHas(
                    'item',
                    fn ($query) => $query->whereIn(
                        'item_type',
                        ItemOptions::serviceDatabaseValues()
                    )
                )
                ->exists();
        }

        $itemIds = collect(session('cart', []))
            ->pluck('item_id')
            ->filter()
            ->unique()
            ->values();

        return $itemIds->isNotEmpty()
            && Item::query()
                ->whereIn('id', $itemIds)
                ->whereIn(
                    'item_type',
                    ItemOptions::serviceDatabaseValues()
                )
                ->exists();
    }
}
