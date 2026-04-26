<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Gate;
use App\Models\Withdrawal;
use Illuminate\Support\Facades\Log;

class WithdrawalService
{
    private WalletServiceClient $walletClient;

    public function __construct()
    {
        $this->walletClient = new WalletServiceClient();
    }

    /**
     * Create and broadcast a withdrawal
     */
    public function createWithdrawal(string $assetGateName, string $toAddress, string $amount): Withdrawal
    {
        // Get asset gate
        $assetGate = Gate::where('name', $assetGateName)->firstOrFail();
        $baseGate = $assetGate->getBaseGate();

        // Validate address
        if (!$this->walletClient->validateAddress('ethereum', $toAddress)) {
            throw new \Exception("Invalid Ethereum address");
        }

        // Get decimals
        $decimals = $assetGate->token_decimals ?? 18;

        // Convert amount to base units using bcmath
        $amountBaseUnits = $this->toBaseUnits($amount, $decimals);

        // Get address for signing (use first available address)
        $address = Address::where('gate_id', $baseGate->id)->firstOrFail();

        // Create withdrawal record
        $withdrawal = Withdrawal::create([
            'asset_gate_id' => $assetGate->id,
            'address_id' => $address->id,
            'to_address' => strtolower($toAddress),
            'amount' => $amount,
            'amount_base_units' => $amountBaseUnits,
            'status' => 'CREATED',
        ]);

        try {
            // Build transaction parameters
            $txParams = $this->buildTxParams($assetGate, $toAddress, $amountBaseUnits, $address, $baseGate);

            // Sign transaction
            $signed = $this->walletClient->signTransaction(
                'ethereum',
                $address->account,
                $address->change,
                $address->address_index,
                $txParams
            );

            // Broadcast transaction
            $rpc = new EthereumRpcClient($baseGate->getRpcUrl());
            $txHash = $rpc->sendRawTransaction($signed['signed_tx']);

            // Update withdrawal
            $withdrawal->update([
                'tx_hash' => $txHash,
                'signed_tx' => $signed['signed_tx'],
                'nonce' => $txParams['nonce'],
                'status' => 'BROADCASTED',
            ]);

            Log::info("Withdrawal broadcasted", [
                'id' => $withdrawal->id,
                'tx_hash' => $txHash,
            ]);

        } catch (\Exception $e) {
            $withdrawal->update([
                'status' => 'FAILED',
                'error_message' => $e->getMessage(),
            ]);

            Log::error("Withdrawal failed", [
                'id' => $withdrawal->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }

        return $withdrawal->fresh();
    }

    /**
     * Build transaction parameters
     */
    private function buildTxParams(Gate $assetGate, string $toAddress, string $amountBaseUnits, Address $address, Gate $baseGate): array
    {
        $rpc = new EthereumRpcClient($baseGate->getRpcUrl());

        // Get nonce
        $nonce = $rpc->getTransactionCount($address->address);

        // Get gas parameters (EIP-1559)
        $feeHistory = $rpc->getFeeHistory(1, 'latest', [25, 75]);
        $baseFee = hexdec($feeHistory['baseFeePerGas'][0] ?? '0x0');
        $maxPriorityFeePerGas = '1500000000'; // 1.5 gwei
        $maxFeePerGas = (string)($baseFee * 2 + (int)$maxPriorityFeePerGas);

        if ($assetGate->isNative()) {
            // Native ETH transfer
            return [
                'to' => strtolower($toAddress),
                'value_wei' => $amountBaseUnits,
                'data' => '0x',
                'nonce' => $nonce,
                'chain_id' => $baseGate->chain_id,
                'gas_limit' => 21000,
                'max_fee_per_gas_wei' => $maxFeePerGas,
                'max_priority_fee_per_gas_wei' => $maxPriorityFeePerGas,
            ];
        } else {
            // ERC20 transfer
            $data = $this->encodeErc20Transfer($toAddress, $amountBaseUnits);

            return [
                'to' => strtolower($assetGate->token_contract),
                'value_wei' => '0',
                'data' => $data,
                'nonce' => $nonce,
                'chain_id' => $baseGate->chain_id,
                'gas_limit' => 65000,
                'max_fee_per_gas_wei' => $maxFeePerGas,
                'max_priority_fee_per_gas_wei' => $maxPriorityFeePerGas,
            ];
        }
    }

    /**
     * Encode ERC20 transfer function call
     */
    private function encodeErc20Transfer(string $to, string $amount): string
    {
        // transfer(address to, uint256 amount)
        // Function selector: 0xa9059cbb
        $selector = 'a9059cbb';
        
        // Pad address to 32 bytes
        $toPadded = str_pad(substr($to, 2), 64, '0', STR_PAD_LEFT);
        
        // Pad amount to 32 bytes
        $amountHex = str_pad(gmp_strval(gmp_init($amount, 10), 16), 64, '0', STR_PAD_LEFT);
        
        return '0x' . $selector . $toPadded . $amountHex;
    }

    /**
     * Convert decimal amount to base units
     */
    private function toBaseUnits(string $amount, int $decimals): string
    {
        // Validate amount format
        if (!preg_match('/^\d+(\.\d+)?$/', $amount)) {
            throw new \Exception("Invalid amount format");
        }

        // Use bcmath for precision
        $multiplier = bcpow('10', (string)$decimals, 0);
        $baseUnits = bcmul($amount, $multiplier, 0);

        return $baseUnits;
    }
}
