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
        Schema::table('mahasiswa_yudisium_checklists', function (Blueprint $table) {
            $table->foreignId('mahasiswa_yudisium_id')
                ->nullable()
                ->after('mahasiswa_id')
                ->constrained('mahasiswa_yudisiums')
                ->cascadeOnDelete();

            // Supporting indexes so dropping mhs_req_unique remains valid on MySQL foreign keys
            $table->index('mahasiswa_id', 'mhs_yudisium_chk_mhs_idx');
            $table->index('yudisium_requirement_id', 'mhs_yudisium_chk_req_idx');
        });

        Schema::table('mahasiswa_yudisium_checklists', function (Blueprint $table) {
            $table->dropUnique('mhs_req_unique');
            $table->unique(['mahasiswa_yudisium_id', 'yudisium_requirement_id'], 'mhs_yudisium_req_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mahasiswa_yudisium_checklists', function (Blueprint $table) {
            $table->dropUnique('mhs_yudisium_req_unique');
            $table->unique(['mahasiswa_id', 'yudisium_requirement_id'], 'mhs_req_unique');
        });

        Schema::table('mahasiswa_yudisium_checklists', function (Blueprint $table) {
            $table->dropForeign(['mahasiswa_yudisium_id']);
            $table->dropIndex('mhs_yudisium_chk_mhs_idx');
            $table->dropIndex('mhs_yudisium_chk_req_idx');
            $table->dropColumn('mahasiswa_yudisium_id');
        });
    }
};
