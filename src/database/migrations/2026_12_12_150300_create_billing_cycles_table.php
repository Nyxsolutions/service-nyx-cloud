<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billing_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->date('period_starts_at');
            $table->date('period_ends_at');
            $table->timestamp('invoiced_at')->nullable();
            $table->timestamps();

            $table->unique(['client_id', 'period_starts_at', 'period_ends_at']);
            $table->index(['period_starts_at', 'period_ends_at', 'invoiced_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_cycles');
    }
};
