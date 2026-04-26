<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indexed_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('base_gate_id')->constrained('gates')->onDelete('cascade');
            $table->unsignedBigInteger('block_number');
            $table->string('block_hash', 66);
            $table->string('parent_hash', 66);
            $table->timestamp('indexed_at');

            $table->unique(['base_gate_id', 'block_number']);
            $table->index('block_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indexed_blocks');
    }
};
