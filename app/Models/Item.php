<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Support\ItemImage;

class Item extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'price',
        'service_pricing_type',
        'service_duration_minutes',
        'service_slot_capacity',
        'category_id',
        'item_type',
        'adat_category',
        'gender',
        'img',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'service_duration_minutes' => 'integer',
        'service_slot_capacity' => 'integer',
        'is_active' => 'boolean',
        'deleted_at' => 'datetime',
    ];

    public function getImageUrlAttribute(): string
    {
        return ItemImage::url($this->img);
    }

    public function getImageSrcsetAttribute(): ?string
    {
        return ItemImage::srcset($this->img);
    }

    public function getImageDimensionsAttribute(): array
    {
        return ItemImage::dimensions($this->img);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function itemVariants()
    {
        return $this->hasMany(ItemVariant::class);
    }

    public function bundleItems()
    {
        return $this->hasMany(BundleItem::class);
    }

    public function serviceAppointments()
    {
        return $this->hasMany(ServiceAppointment::class);
    }
}
