<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WalletServiceClient
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.wallet.url', 'http://127.0.0.1:8000');
    }

    /**
     * Create a new address
     */
    public function createAddress(string $gate, int $account, int $change, int $addressIndex): string
    {
        $response = Http::post("{$this->baseUrl}/api/v1/createaddress", [
            'gate' => $gate,
            'account' => $account,
            'change' => $change,
            'address_index' => $addressIndex,
        ]);

        if (!$response->successful()) {
            throw new \Exception("Failed to create address: " . $response->body());
        }

        return $response->json('address');
    }

    /**
     * Validate an address
     */
    public function validateAddress(string $gate, string $address): bool
    {
        $response = Http::post("{$this->baseUrl}/api/v1/validateaddress", [
            'gate' => $gate,
            'address' => $address,
        ]);

        if (!$response->successful()) {
            throw new \Exception("Failed to validate address: " . $response->body());
        }

        return $response->json('valid', false);
    }

    /**
     * Sign a transaction
     */
    public function signTransaction(
        string $gate,
        int $account,
        int $change,
        int $addressIndex,
        array $txParams
    ): array {
        $response = Http::post("{$this->baseUrl}/api/v1/tx", [
            'gate' => $gate,
            'account' => $account,
            'change' => $change,
            'address_index' => $addressIndex,
            'tx_params' => $txParams,
        ]);

        if (!$response->successful()) {
            throw new \Exception("Failed to sign transaction: " . $response->body());
        }

        return [
            'tx_hash' => $response->json('tx_hash'),
            'signed_tx' => $response->json('signed_tx'),
        ];
    }
}
