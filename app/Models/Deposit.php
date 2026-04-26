<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deposit extends Model
{
    protected $fillable = [
        'asset_gate_id',
        'address_id',
        'tx_hash',
        'log_index',
        'block_number',
        'block_hash',
        'from_address',
        'to_address',
        'amount_base_units',
    ];

    protected $casts = [
        'log_index' => 'integer',
        'block_number' => 'integer',
    ];

    public function assetGate(): BelongsTo
    {
        return $this->belongsTo(Gate::class, 'asset_gate_id');
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /**
     * Get human-readable amount
     */
    public function getAmountAttribute(): string
    {
        $decimals = $this->assetGate->token_decimals ?? 18;
        return bcdiv($this->amount_base_units, bcpow('10', (string)$decimals), $decimals);
    }
}
