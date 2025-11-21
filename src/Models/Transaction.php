<?php

namespace SoftPayment\PaymentGateways\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'gateway',
        'reference',
        'amount',
        'currency',
        'status',
        'customer_email',
        'customer_name',
        'metadata',
        'gateway_response',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'metadata' => 'array',
        'gateway_response' => 'array',
        'user_id' => 'integer',
    ];

    /**
     * Get the transaction logs for this transaction
     */
    public function logs()
    {
        return $this->hasMany(TransactionLog::class, 'reference', 'reference')
            ->where('gateway', $this->gateway);
    }

    /**
     * Get the user that owns the transaction
     */
    public function user()
    {
        $userModel = config('auth.providers.users.model', \App\Models\User::class);
        return $this->belongsTo($userModel);
    }
}

