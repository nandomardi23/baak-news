<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->string('id_jenis_daftar', 20)->nullable()->after('id_periode');
            $table->string('nama_jenis_daftar', 100)->nullable()->after('id_jenis_daftar');
            $table->string('nama_jalur_daftar', 100)->nullable()->after('nama_jenis_daftar');
            $table->unsignedInteger('sks_diakui')->nullable()->after('sks_total');

            $table->index('id_jenis_daftar');
            $table->index('nama_jenis_daftar');
        });

        // Backfill from already-synced riwayat_pendidikan_mahasiswa records
        if (Schema::hasTable('riwayat_pendidikan_mahasiswa')) {
            DB::table('riwayat_pendidikan_mahasiswa')
                ->orderBy('id')
                ->chunk(200, function ($rows) {
                    foreach ($rows as $row) {
                        $update = [
                            'id_jenis_daftar' => $row->id_jenis_daftar,
                            'nama_jenis_daftar' => $row->nama_jenis_daftar,
                            'nama_jalur_daftar' => $row->nama_jalur_daftar,
                            'sks_diakui' => $row->sks_diakui,
                        ];

                        $updated = 0;
                        if (!empty($row->id_registrasi_mahasiswa)) {
                            $updated = DB::table('mahasiswa')
                                ->where('id_registrasi_mahasiswa', $row->id_registrasi_mahasiswa)
                                ->update($update);
                        }

                        if ($updated === 0 && !empty($row->nim)) {
                            DB::table('mahasiswa')
                                ->where('nim', $row->nim)
                                ->whereNull('nama_jenis_daftar')
                                ->update($update);
                        }
                    }
                });
        }
    }

    public function down(): void
    {
        Schema::table('mahasiswa', function (Blueprint $table) {
            $table->dropIndex(['id_jenis_daftar']);
            $table->dropIndex(['nama_jenis_daftar']);
            $table->dropColumn([
                'id_jenis_daftar',
                'nama_jenis_daftar',
                'nama_jalur_daftar',
                'sks_diakui',
            ]);
        });
    }
};
