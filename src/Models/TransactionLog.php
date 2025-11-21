<?php

namespace SoftPayment\PaymentGateways\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TransactionLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'gateway',
        'request_id',
        'method',
        'url',
        'request_data',
        'response_data',
        'status_code',
        'duration_ms',
        'reference',
    ];

    protected $casts = [
        'request_data' => 'array',
        'response_data' => 'array',
        'duration_ms' => 'float',
    ];

    /**
     * Get the transaction associated with this log
     */
    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'reference', 'reference')
            ->where('gateway', $this->gateway);
    }
}

