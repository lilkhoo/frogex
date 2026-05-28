<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyTargetBreakdown extends Model
{
    use HasFactory;

    protected $fillable = [
        'sales_target_id',
        'date',
        'target_amount',
    ];

    protected $casts = [
        'date'          => 'date',
        'target_amount' => 'decimal:2',
    ];

    public function target(): BelongsTo
    {
        return $this->belongsTo(SalesTarget::class, 'sales_target_id');
    }
}
