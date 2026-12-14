<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_catalog', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('category')->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('service_records', function (Blueprint $table) {
            $table->renameColumn('service_name', 'source_description');
            $table->string('source_description')->nullable()->change();
            $table->foreignId('service_catalog_id')->nullable()->after('import_run_id')->constrained('service_catalog')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('service_catalog_id');
            $table->renameColumn('source_description', 'service_name');
        });

        Schema::dropIfExists('service_catalog');
    }
};
