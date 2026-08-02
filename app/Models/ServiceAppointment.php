<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceAppointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'order_item_id',
        'item_id',
        'appointment_code',
        'appointment_date',
        'starts_at',
        'ends_at',
        'people_count',
        'duration_minutes',
        'pricing_type',
        'unit_price',
        'subtotal',
        'location_type',
        'location_address',
        'source_type',
        'appointment_status',
        'notes',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'people_count' => 'integer',
        'duration_minutes' => 'integer',
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
