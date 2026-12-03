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
        Schema::table('yudisium_requirements', function (Blueprint $table) {
            $table->json('allowed_file_types')->nullable()->after('is_upload_required');
            $table->unsignedInteger('max_file_size')->default(2048)->after('allowed_file_types');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('yudisium_requirements', function (Blueprint $table) {
            $table->dropColumn(['allowed_file_types', 'max_file_size']);
        });
    }
};
