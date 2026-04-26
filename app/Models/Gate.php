<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Gate extends Model
{
    protected $fillable = [
        'name',
        'rpc_url',
        'chain_id',
        'confirmations_required',
        'parent_gate_id',
        'asset_type',
        'token_contract',
        'token_decimals',
    ];

    protected $casts = [
        'chain_id' => 'integer',
        'confirmations_required' => 'integer',
        'token_decimals' => 'integer',
    ];

    public function parentGate(): BelongsTo
    {
        return $this->belongsTo(Gate::class, 'parent_gate_id');
    }

    public function childGates(): HasMany
    {
        return $this->hasMany(Gate::class, 'parent_gate_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class, 'asset_gate_id');
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class, 'asset_gate_id');
    }

    public function indexedBlocks(): HasMany
    {
        return $this->hasMany(IndexedBlock::class, 'base_gate_id');
    }

    /**
     * Get the BASE gate (either self or parent)
     */
    public function getBaseGate(): Gate
    {
        return $this->parent_gate_id ? $this->parentGate : $this;
    }

    /**
     * Get RPC URL (from self or parent)
     */
    public function getRpcUrl(): string
    {
        if ($this->rpc_url) {
            return $this->rpc_url;
        }

        if ($this->parentGate) {
            return $this->parentGate->rpc_url;
        }

        throw new \Exception("No RPC URL configured for gate {$this->name}");
    }

    public function isNative(): bool
    {
        return $this->asset_type === 'NATIVE';
    }

    public function isErc20(): bool
    {
        return $this->asset_type === 'ERC20';
    }
}
