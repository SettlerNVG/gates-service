<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_gate_id')->constrained('gates')->onDelete('cascade');
            $table->foreignId('address_id')->nullable()->constrained('addresses')->onDelete('set null');
            $table->string('to_address', 42);
            $table->string('amount'); // Decimal string
            $table->string('amount_base_units', 78); // Wei/base units
            $table->enum('status', ['CREATED', 'BROADCASTED', 'CONFIRMED', 'FAILED'])->default('CREATED');
            $table->string('tx_hash', 66)->nullable();
            $table->text('signed_tx')->nullable();
            $table->unsignedBigInteger('nonce')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('tx_hash');
            $table->index('asset_gate_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};
