<?php

namespace App\Console\Commands;

use App\Models\Gate;
use App\Services\BlockchainIndexer;
use Illuminate\Console\Command;

class BlockchainIndexCommand extends Command
{
    protected $signature = 'blockchain:index 
                            {--base_gate= : Name of the base gate to index}';

    protected $description = 'Index blockchain transactions for deposits';

    public function handle(): int
    {
        $baseGateName = $this->option('base_gate');

        if (!$baseGateName) {
            $this->error('--base_gate option is required');
            return self::FAILURE;
        }

        $baseGate = Gate::where('name', $baseGateName)
            ->whereNull('parent_gate_id')
            ->first();

        if (!$baseGate) {
            $this->error("Base gate '{$baseGateName}' not found");
            return self::FAILURE;
        }

        $this->info("Starting indexer for {$baseGate->name}");

        try {
            $indexer = new BlockchainIndexer($baseGate);
            $indexer->index();

            $this->info("Indexing completed successfully");
            return self::SUCCESS;

        } catch (\Exception $e) {
            $this->error("Indexing failed: " . $e->getMessage());
            $this->error($e->getTraceAsString());
            return self::FAILURE;
        }
    }
}
