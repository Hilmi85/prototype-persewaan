<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bundle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'bundle_code',
        'bundle_name',
        'description',
        'package_category',
        'jenis_acara',
        'kategori_adat',
        'gender',
        'butuh_rias',
        'budget_category',
        'price',
        'deposit',
        'rental_duration_days',
        'terms_conditions',
        'image_path',
        'is_custom',
        'is_active',
    ];

    protected $casts = [
        'butuh_rias' => 'boolean',
        'is_custom' => 'boolean',
        'is_active' => 'boolean',
        'price' => 'decimal:2',
        'deposit' => 'decimal:2',
        'rental_duration_days' => 'integer',
        'deleted_at' => 'datetime',
    ];

    public function bundleItems()
    {
        return $this->hasMany(BundleItem::class);
    }

    public function items()
    {
        return $this->belongsToMany(Item::class, 'bundle_items')
            ->withPivot(['quantity', 'is_required'])
            ->withTimestamps();
    }

    public function recommendationRules()
    {
        return $this->hasMany(RecommendationRule::class);
    }

    public function orderBundles()
    {
        return $this->hasMany(OrderBundle::class);
    }

    public function recommendationHistories()
    {
        return $this->hasMany(RecommendationHistory::class, 'recommended_bundle_id');
    }
}
