<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_code',
        'checkout_token',
        'user_id',
        'recommended_bundle_id',
        'recommendation_history_id',
        'jenis_acara',
        'kategori_adat',
        'gender',
        'butuh_rias',
        'budget',
        'package_quantity',
        'rental_days',
        'subtotal',
        'tax',
        'deposit_total',
        'additional_fee',
        'delivery_fee',
        'discount_total',
        'grand_total',
        'status',
        'table_number',
        'payment_method',
        'note',
        'notes',
        'event_location',
        'terms_accepted_at',
        'terms_snapshot',
    ];

    protected $casts = [
        'butuh_rias' => 'boolean',
        'subtotal' => 'decimal:2',
        'tax' => 'decimal:2',
        'deposit_total' => 'decimal:2',
        'additional_fee' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'package_quantity' => 'integer',
        'rental_days' => 'integer',
        'terms_accepted_at' => 'datetime',
        'terms_snapshot' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function orderBundles()
    {
        return $this->hasMany(OrderBundle::class);
    }

    public function rentalBookings()
    {
        return $this->hasMany(RentalBooking::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function serviceAppointments()
    {
        return $this->hasMany(ServiceAppointment::class);
    }

    public function recommendedBundle()
    {
        return $this->belongsTo(Bundle::class, 'recommended_bundle_id');
    }

    public function recommendationHistory()
    {
        return $this->belongsTo(RecommendationHistory::class);
    }
}
