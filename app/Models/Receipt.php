<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'work_order_id',
        'released_by_id',
        'receipt_number',
        'total_amount',
        'issued_at',
        'notes',
        'is_paid',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
            'total_amount' => 'decimal:2',
            'is_paid' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $receipt): void {
            if (! $receipt->receipt_number) {
                $receipt->receipt_number = 'RCPT-'.now()->format('YmdHis').'-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by_id');
    }
}
