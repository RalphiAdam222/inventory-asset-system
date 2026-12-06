<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->foreignId('borrower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('loan_date');
            $table->date('expected_return_date');
            $table->date('actual_return_date')->nullable();
            // baik | rusak_ringan | rusak_berat | perlu_perawatan
            $table->string('condition_on_return')->nullable();
            // dipinjam | dikembalikan | terlambat
            $table->string('status')->default('dipinjam');
            $table->text('notes')->nullable();
            $table->text('return_notes')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('expected_return_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
