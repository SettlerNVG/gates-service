<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class EthereumRpcClient
{
    private string $rpcUrl;

    public function __construct(string $rpcUrl)
    {
        $this->rpcUrl = $rpcUrl;
    }

    private function call(string $method, array $params = []): mixed
    {
        $response = Http::post($this->rpcUrl, [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => $method,
            'params' => $params,
        ]);

        if (!$response->successful()) {
            throw new \Exception("RPC call failed: " . $response->body());
        }

        $data = $response->json();

        if (isset($data['error'])) {
            throw new \Exception("RPC error: " . json_encode($data['error']));
        }

        return $data['result'] ?? null;
    }

    public function getBlockNumber(): int
    {
        $hex = $this->call('eth_blockNumber');
        return hexdec($hex);
    }

    public function getBlockByNumber(int $blockNumber, bool $fullTransactions = true): ?array
    {
        $hex = '0x' . dechex($blockNumber);
        return $this->call('eth_getBlockByNumber', [$hex, $fullTransactions]);
    }

    public function getTransactionReceipt(string $txHash): ?array
    {
        return $this->call('eth_getTransactionReceipt', [$txHash]);
    }

    public function sendRawTransaction(string $signedTx): string
    {
        return $this->call('eth_sendRawTransaction', [$signedTx]);
    }

    public function getTransactionCount(string $address, string $block = 'latest'): int
    {
        $hex = $this->call('eth_getTransactionCount', [$address, $block]);
        return hexdec($hex);
    }

    public function getGasPrice(): string
    {
        $hex = $this->call('eth_gasPrice');
        return (string)hexdec($hex);
    }

    public function estimateGas(array $transaction): int
    {
        $hex = $this->call('eth_estimateGas', [$transaction]);
        return hexdec($hex);
    }

    public function getLogs(array $filter): array
    {
        return $this->call('eth_getLogs', [$filter]) ?? [];
    }

    public function getMaxPriorityFeePerGas(): string
    {
        $hex = $this->call('eth_maxPriorityFeePerGas');
        return (string)hexdec($hex);
    }

    public function getFeeHistory(int $blockCount, string $newestBlock, array $rewardPercentiles = []): array
    {
        return $this->call('eth_feeHistory', [
            '0x' . dechex($blockCount),
            $newestBlock,
            $rewardPercentiles
        ]) ?? [];
    }
}
