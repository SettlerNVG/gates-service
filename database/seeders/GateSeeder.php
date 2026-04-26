<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GateSeeder extends Seeder
{
    public function run(): void
    {
        $ethSepoliaId = DB::table('gates')->insertGetId([
            'name' => 'eth_sepolia',
            'rpc_url' => env('ETHEREUM_SEPOLIA_RPC', 'https://sepolia.infura.io/v3/YOUR_KEY'),
            'chain_id' => 11155111,
            'confirmations_required' => 12,
            'parent_gate_id' => null,
            'asset_type' => 'NATIVE',
            'token_contract' => null,
            'token_decimals' => 18,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('gates')->insert([
            'name' => 'usdc_sepolia',
            'rpc_url' => null,
            'chain_id' => 11155111,
            'confirmations_required' => 12,
            'parent_gate_id' => $ethSepoliaId,
            'asset_type' => 'ERC20',
            'token_contract' => env('USDC_SEPOLIA_CONTRACT', '0x1c7D4B196Cb0C7B01d743Fbc6116a902379C7238'),
            'token_decimals' => 6,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
