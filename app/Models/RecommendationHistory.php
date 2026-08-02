<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RecommendationHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'session_id',
        'recommendation_rule_id',
        'recommended_bundle_id',
        'matched_rule',
        'status',
        'reason',
        'input_normalized',
        'rental_start',
        'rental_end',
        'quantity',
        'event_location',
        'customer_notes',
    ];

    protected $casts = [
        'input_normalized' => 'array',
        'rental_start' => 'date',
        'rental_end' => 'date',
        'quantity' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function rule()
    {
        return $this->belongsTo(RecommendationRule::class, 'recommendation_rule_id');
    }

    public function bundle()
    {
        return $this->belongsTo(Bundle::class, 'recommended_bundle_id');
    }
}
