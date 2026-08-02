<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecommendationRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'rule_code',
        'rule_name',
        'bundle_id',
        'jenis_acara',
        'kategori_adat',
        'gender',
        'butuh_rias',
        'budget',
        'priority',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'bundle_id' => 'integer',
        'butuh_rias' => 'boolean',
        'priority' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Setiap rule menghasilkan satu bundle.
     */
    public function bundle(): BelongsTo
    {
        return $this->belongsTo(Bundle::class);
    }

    /**
     * Scope untuk mengambil rule aktif.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function recommendationHistories()
    {
        return $this->hasMany(RecommendationHistory::class);
    }
}
