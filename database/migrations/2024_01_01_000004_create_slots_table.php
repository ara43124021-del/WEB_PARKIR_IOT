<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slots', function (Blueprint $table) {
            $table->id();
            $table->string('number', 2)->unique();
            $table->enum('status', ['kosong', 'dipesan', 'terisi'])->default('kosong');
            $table->unsignedBigInteger('reserved_by')->nullable();
            $table->timestamp('reserved_until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slots');
    }
};
