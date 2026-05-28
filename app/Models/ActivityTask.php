<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'activity_id',
        'title',
        'is_done',
        'sort_order',
        'created_by',
        'done_by',
        'done_at',
    ];

    protected $casts = [
        'is_done'    => 'boolean',
        'done_at'    => 'datetime',
        'sort_order' => 'integer',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'done_by');
    }
}
