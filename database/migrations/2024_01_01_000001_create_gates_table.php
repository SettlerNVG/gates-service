<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gates', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('rpc_url')->nullable();
            $table->unsignedBigInteger('chain_id')->nullable();
            $table->unsignedInteger('confirmations_required')->default(12);
            $table->foreignId('parent_gate_id')->nullable()->constrained('gates')->onDelete('cascade');
            $table->enum('asset_type', ['NATIVE', 'ERC20']);
            $table->string('token_contract')->nullable();
            $table->unsignedTinyInteger('token_decimals')->nullable();
            $table->timestamps();

            $table->index('parent_gate_id');
            $table->index('asset_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gates');
    }
};
