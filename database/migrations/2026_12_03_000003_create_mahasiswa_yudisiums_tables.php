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
        Schema::create('mahasiswa_yudisiums', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademik')->restrictOnDelete();
            $table->string('jenis_tugas_akhir', 20);
            $table->text('judul_id');
            $table->text('judul_en');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('catatan')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['mahasiswa_id', 'tahun_akademik_id'], 'mhs_yudisium_periode_unique');
        });

        Schema::create('mahasiswa_yudisium_dosens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_yudisium_id')->constrained('mahasiswa_yudisiums')->cascadeOnDelete();
            $table->enum('peran', ['pembimbing', 'penguji']);
            $table->unsignedTinyInteger('urutan');
            $table->enum('tipe', ['internal', 'external']);
            $table->foreignId('dosen_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->string('nama_eksternal')->nullable();
            $table->string('gelar_eksternal', 100)->nullable();
            $table->timestamps();

            $table->index(['mahasiswa_yudisium_id', 'peran', 'urutan'], 'yudisium_dosen_role_order_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mahasiswa_yudisium_dosens');
        Schema::dropIfExists('mahasiswa_yudisiums');
    }
};
