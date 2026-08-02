<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ServiceAppointment;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class MakeupServiceAvailabilityService
{
    public const BLOCKING_ORDER_STATUSES = [
        'pending',
        'confirmed',
        'booked',
        'in_progress',
        'success',
    ];

    public const BLOCKING_APPOINTMENT_STATUSES = [
        'pending',
        'confirmed',
        'in_progress',
    ];

    public function schedule(Item $service, string $date, string $time): array
    {
        $startsAt = Carbon::createFromFormat(
            'Y-m-d H:i',
            $date.' '.$time,
            config('app.timezone', 'Asia/Jakarta')
        );
        $duration = max(15, (int) ($service->service_duration_minutes ?: 90));
        $endsAt = $startsAt->copy()->addMinutes($duration);

        return [
            'appointment_date' => $startsAt->toDateString(),
            'appointment_time' => $startsAt->format('H:i'),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'duration_minutes' => $duration,
        ];
    }

    public function availability(
        Item $service,
        string $date,
        string $time,
        ?int $ignoreOrderId = null
    ): array {
        $schedule = $this->schedule($service, $date, $time);
        $capacity = max(1, (int) ($service->service_slot_capacity ?: 1));

        $reserved = (int) ServiceAppointment::query()
            ->join('orders', 'service_appointments.order_id', '=', 'orders.id')
            ->whereNull('orders.deleted_at')
            ->where('service_appointments.item_id', $service->id)
            ->whereIn('orders.status', self::BLOCKING_ORDER_STATUSES)
            ->whereIn(
                'service_appointments.appointment_status',
                self::BLOCKING_APPOINTMENT_STATUSES
            )
            ->where(
                'service_appointments.starts_at',
                '<',
                $schedule['ends_at']
            )
            ->where(
                'service_appointments.ends_at',
                '>',
                $schedule['starts_at']
            )
            ->when(
                $ignoreOrderId,
                fn ($query) => $query->where(
                    'orders.id',
                    '!=',
                    $ignoreOrderId
                )
            )
            ->sum('service_appointments.people_count');

        return array_merge($schedule, [
            'capacity' => $capacity,
            'reserved' => $reserved,
            'available_capacity' => max(0, $capacity - $reserved),
        ]);
    }

    public function ensureAvailable(
        Item $service,
        int $peopleCount,
        string $date,
        string $time,
        ?int $ignoreOrderId = null
    ): array {
        $availability = $this->availability(
            $service,
            $date,
            $time,
            $ignoreOrderId
        );

        if ($availability['starts_at']->lte(now())) {
            throw ValidationException::withMessages([
                'service_time' => 'Tanggal dan jam rias harus berada setelah waktu sekarang.',
            ]);
        }

        if ($peopleCount > $availability['available_capacity']) {
            throw ValidationException::withMessages([
                'service_time' => 'Slot '.$service->name.' pada '
                    .$availability['starts_at']->format('d-m-Y H:i')
                    .' tidak mencukupi. Kapasitas tersisa: '
                    .$availability['available_capacity'].' orang.',
            ]);
        }

        return $availability;
    }
}
