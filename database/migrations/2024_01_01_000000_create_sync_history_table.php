<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sync_history', function (Blueprint $table) {
            $table->id();
            $table->enum('sync_type', ['odoo_to_unopim', 'unopim_to_odoo', 'unopim_to_shopify']);
            $table->string('actor'); // user/email hoặc "cron", "webhook"
            $table->string('product_name');
            $table->enum('status', ['pending', 'running', 'success', 'failed']);
            $table->text('message')->nullable(); // ghi chú lỗi/thành công
            $table->timestamps();
            
            // Indexes
            $table->index('sync_type');
            $table->index('status');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sync_history');
    }
};
