<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('token', 32)->unique();
            $table->foreignId('slot_id')->constrained('slots')->cascadeOnDelete();
            $table->string('slot_number', 2);
            $table->timestamp('entry_at')->nullable();
            $table->timestamp('exit_at')->nullable();
            $table->timestamp('qr_scanned_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('gate_in_opened_at')->nullable();
            $table->timestamp('reserved_until')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->unsignedInteger('amount')->nullable();
            $table->enum('status', [
                'dipesan', 'aktif', 'menunggu_bayar', 'lunas', 'kedaluwarsa', 'ditolak',
            ])->default('dipesan');
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
