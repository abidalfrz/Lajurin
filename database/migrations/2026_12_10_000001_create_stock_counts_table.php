<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_counts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('approver_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('snapshot_movement_id')->nullable()->constrained('stock_movements')->restrictOnDelete();
            $table->foreignId('adjustment_id')->nullable()->unique()->constrained('stock_movements')->restrictOnDelete();
            $table->unsignedInteger('system_stock');
            $table->unsignedInteger('physical_stock');
            $table->string('reason', 500);
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_counts');
    }
};
