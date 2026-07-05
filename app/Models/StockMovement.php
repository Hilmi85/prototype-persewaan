<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_variant_id',
        'order_id',
        'rental_booking_id',
        'user_id',
        'movement_type',
        'quantity',
        'stock_before',
        'stock_after',
        'available_before',
        'available_after',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'stock_before' => 'integer',
        'stock_after' => 'integer',
        'available_before' => 'integer',
        'available_after' => 'integer',
    ];

    public function itemVariant()
    {
        return $this->belongsTo(ItemVariant::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function rentalBooking()
    {
        return $this->belongsTo(RentalBooking::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
