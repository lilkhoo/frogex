<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyKpiEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'project_id',
        'sales_target_id',
        'daily_sales_entry_id',
        'kpi_key',
        'date',
        'actual_value',
    ];

    protected $casts = [
        'date'         => 'date',
        'actual_value' => 'decimal:2',
    ];

    public function user(): BelongsTo         { return $this->belongsTo(User::class); }
    public function project(): BelongsTo      { return $this->belongsTo(Project::class); }
    public function target(): BelongsTo       { return $this->belongsTo(SalesTarget::class, 'sales_target_id'); }
    public function salesEntry(): BelongsTo   { return $this->belongsTo(DailySalesEntry::class, 'daily_sales_entry_id'); }
}
