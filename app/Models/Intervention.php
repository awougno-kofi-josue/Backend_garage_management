<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Intervention extends Model
{
    use HasFactory;

    protected $fillable = [
        'work_order_id',
        'mechanic_id',
        'title',
        'details',
        'diagnosis',
        'solution',
        'tools_used',
        'labor_hours',
        'labor_cost',
        'parts_cost',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'tools_used' => 'array',
            'labor_hours' => 'decimal:2',
            'labor_cost' => 'decimal:2',
            'parts_cost' => 'decimal:2',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function mechanic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mechanic_id');
    }
}
