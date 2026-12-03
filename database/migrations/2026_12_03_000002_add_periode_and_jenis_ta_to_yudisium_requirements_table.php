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
            $table->foreignId('tahun_akademik_id')
                ->nullable()
                ->after('program_studi_id')
                ->constrained('tahun_akademik')
                ->nullOnDelete();
            $table->string('jenis_tugas_akhir', 20)
                ->nullable()
                ->after('tahun_akademik_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('yudisium_requirements', function (Blueprint $table) {
            $table->dropForeign(['tahun_akademik_id']);
            $table->dropColumn(['tahun_akademik_id', 'jenis_tugas_akhir']);
        });
    }
};
