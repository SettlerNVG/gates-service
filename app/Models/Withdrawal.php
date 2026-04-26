<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Withdrawal extends Model
{
    protected $fillable = [
        'asset_gate_id',
        'address_id',
        'to_address',
        'amount',
        'amount_base_units',
        'status',
        'tx_hash',
        'signed_tx',
        'nonce',
        'error_message',
    ];

    protected $casts = [
        'nonce' => 'integer',
    ];

    public function assetGate(): BelongsTo
    {
        return $this->belongsTo(Gate::class, 'asset_gate_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }
}
