<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Deposit;
use App\Models\Gate;
use App\Models\IndexedBlock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BlockchainIndexer
{
    private EthereumRpcClient $rpc;
    private Gate $baseGate;

    public function __construct(Gate $baseGate)
    {
        $this->baseGate = $baseGate;
        $this->rpc = new EthereumRpcClient($baseGate->getRpcUrl());
    }

    /**
     * Индексируем блоки начиная с последнего обработанного
     */
    public function index(): void
    {
        $startBlock = $this->getStartBlock();
        $latestBlock = $this->rpc->getBlockNumber();

        Log::info("Indexing blocks", [
            'base_gate' => $this->baseGate->name,
            'start' => $startBlock,
            'latest' => $latestBlock,
        ]);

        for ($blockNumber = $startBlock; $blockNumber <= $latestBlock; $blockNumber++) {
            $this->indexBlock($blockNumber);
        }

        Log::info("Indexing completed", [
            'blocks_processed' => $latestBlock - $startBlock + 1,
        ]);
    }

    /**
     * Определяем с какого блока начинать индексацию
     */
    private function getStartBlock(): int
    {
        $lastIndexed = IndexedBlock::where('base_gate_id', $this->baseGate->id)
            ->orderBy('block_number', 'desc')
            ->first();

        if ($lastIndexed) {
            $block = $this->rpc->getBlockByNumber($lastIndexed->block_number + 1);
            
            if ($block && $block['parentHash'] !== $lastIndexed->block_hash) {
                Log::warning("Reorg detected!", [
                    'block_number' => $lastIndexed->block_number + 1,
                    'expected_parent' => $lastIndexed->block_hash,
                    'actual_parent' => $block['parentHash'],
                ]);
                
                $this->handleReorg($lastIndexed->block_number);
                return $lastIndexed->block_number;
            }

            return $lastIndexed->block_number + 1;
        }

        return $this->rpc->getBlockNumber() - 10;
    }

    /**
     * Обрабатываем реорганизацию блокчейна
     */
    private function handleReorg(int $fromBlock): void
    {
        DB::transaction(function () use ($fromBlock) {
            Deposit::whereHas('assetGate', function ($query) {
                $query->where('id', $this->baseGate->id)
                    ->orWhere('parent_gate_id', $this->baseGate->id);
            })
            ->where('block_number', '>=', $fromBlock)
            ->delete();

            IndexedBlock::where('base_gate_id', $this->baseGate->id)
                ->where('block_number', '>=', $fromBlock)
                ->delete();

            Log::info("Reorg handled", ['from_block' => $fromBlock]);
        });
    }

    private function indexBlock(int $blockNumber): void
    {
        $block = $this->rpc->getBlockByNumber($blockNumber);

        if (!$block) {
            Log::warning("Block not found", ['block_number' => $blockNumber]);
            return;
        }

        DB::transaction(function () use ($block, $blockNumber) {
            IndexedBlock::create([
                'base_gate_id' => $this->baseGate->id,
                'block_number' => $blockNumber,
                'block_hash' => $block['hash'],
                'parent_hash' => $block['parentHash'],
                'indexed_at' => now(),
            ]);

            foreach ($block['transactions'] as $tx) {
                $this->indexTransaction($tx, $block);
            }

            $this->indexErc20Events($blockNumber, $block['hash']);
        });

        Log::debug("Block indexed", ['block_number' => $blockNumber]);
    }

    private function indexTransaction(array $tx, array $block): void
    {
        if (!isset($tx['value']) || hexdec($tx['value']) == 0) {
            return;
        }

        $address = Address::where('gate_id', $this->baseGate->id)
            ->where('address', strtolower($tx['to'] ?? ''))
            ->first();

        if (!$address) {
            return;
        }

        if ($this->baseGate->asset_type !== 'NATIVE') {
            return;
        }

        Deposit::firstOrCreate(
            [
                'asset_gate_id' => $this->baseGate->id,
                'tx_hash' => $tx['hash'],
                'log_index' => 0,
            ],
            [
                'address_id' => $address->id,
                'block_number' => hexdec($block['number']),
                'block_hash' => $block['hash'],
                'from_address' => strtolower($tx['from']),
                'to_address' => strtolower($tx['to']),
                'amount_base_units' => (string)hexdec($tx['value']),
            ]
        );

        Log::info("Native deposit found", [
            'tx_hash' => $tx['hash'],
            'to' => $tx['to'],
            'value' => hexdec($tx['value']),
        ]);
    }

    private function indexErc20Events(int $blockNumber, string $blockHash): void
    {
        $erc20Gates = Gate::where('parent_gate_id', $this->baseGate->id)
            ->where('asset_type', 'ERC20')
            ->get();

        foreach ($erc20Gates as $assetGate) {
            $this->indexErc20Transfer($assetGate, $blockNumber, $blockHash);
        }
    }

    /**
     * Индексируем Transfer события для конкретного ERC20 токена
     */
    private function indexErc20Transfer(Gate $assetGate, int $blockNumber, string $blockHash): void
    {
        $transferTopic = '0xddf252ad1be2c89b69c2b068fc378daa952ba7f163c4a11628f55a4df523b3ef';

        $ourAddresses = Address::where('gate_id', $this->baseGate->id)
            ->pluck('address')
            ->map(fn($addr) => strtolower($addr))
            ->toArray();

        if (empty($ourAddresses)) {
            return;
        }

        $logs = $this->rpc->getLogs([
            'fromBlock' => '0x' . dechex($blockNumber),
            'toBlock' => '0x' . dechex($blockNumber),
            'address' => $assetGate->token_contract,
            'topics' => [$transferTopic],
        ]);

        foreach ($logs as $log) {
            if (count($log['topics']) < 3) {
                continue;
            }

            $to = '0x' . substr($log['topics'][2], -40);
            
            if (!in_array(strtolower($to), $ourAddresses)) {
                continue;
            }

            $address = Address::where('gate_id', $this->baseGate->id)
                ->where('address', strtolower($to))
                ->first();

            if (!$address) {
                continue;
            }

            $from = '0x' . substr($log['topics'][1], -40);
            $value = hexdec($log['data']);
            $logIndex = hexdec($log['logIndex']);

            Deposit::firstOrCreate(
                [
                    'asset_gate_id' => $assetGate->id,
                    'tx_hash' => $log['transactionHash'],
                    'log_index' => $logIndex,
                ],
                [
                    'address_id' => $address->id,
                    'block_number' => $blockNumber,
                    'block_hash' => $blockHash,
                    'from_address' => strtolower($from),
                    'to_address' => strtolower($to),
                    'amount_base_units' => (string)$value,
                ]
            );

            Log::info("ERC20 deposit found", [
                'asset_gate' => $assetGate->name,
                'tx_hash' => $log['transactionHash'],
                'to' => $to,
                'value' => $value,
            ]);
        }
    }
}
