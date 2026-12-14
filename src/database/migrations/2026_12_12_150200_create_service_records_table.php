<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('import_run_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source');
            $table->string('source_external_id')->nullable();
            $table->string('product_code')->nullable()->index();
            $table->string('service_name');
            $table->string('provider')->nullable();
            $table->string('domain')->nullable()->index();
            $table->string('account_email')->nullable()->index();
            $table->string('source_status')->nullable();
            $table->string('renewal_mode')->nullable();
            $table->date('expires_at')->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('needs_review')->default(false)->index();
            $table->timestamp('last_seen_at')->nullable();
            $table->json('source_data')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['source', 'source_external_id']);
            $table->index(['client_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_records');
    }
};
