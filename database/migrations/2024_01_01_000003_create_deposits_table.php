<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_gate_id')->constrained('gates')->onDelete('cascade');
            $table->foreignId('address_id')->constrained('addresses')->onDelete('cascade');
            $table->string('tx_hash', 66);
            $table->unsignedInteger('log_index')->default(0);
            $table->unsignedBigInteger('block_number');
            $table->string('block_hash', 66);
            $table->string('from_address', 42);
            $table->string('to_address', 42);
            $table->string('amount_base_units', 78); // Для больших чисел
            $table->timestamps();

            $table->unique(['asset_gate_id', 'tx_hash', 'log_index']);
            $table->index('block_number');
            $table->index('tx_hash');
            $table->index('address_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposits');
    }
};
