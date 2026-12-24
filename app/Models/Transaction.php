<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'wallet_id', 'amount', 'type', 'description',
        'balance_before', 'balance_after', 'metadata'
    ];

    protected $casts = ['metadata' => 'json'];

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }
}
