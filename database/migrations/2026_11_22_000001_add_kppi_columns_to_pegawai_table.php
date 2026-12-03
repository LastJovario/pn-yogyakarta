<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            if (!Schema::hasColumn('pegawai', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }

            if (!Schema::hasColumn('pegawai', 'kategori_jabatan')) {
                $table->string('kategori_jabatan', 20)->default('PELAKSANA')->after('jabatan')->index();
            }

            if (!Schema::hasColumn('pegawai', 'urutan_golongan')) {
                $table->unsignedTinyInteger('urutan_golongan')->nullable()->after('golongan')->index();
            }

            if (!Schema::hasColumn('pegawai', 'tmt_pangkat_terakhir')) {
                $table->date('tmt_pangkat_terakhir')->nullable()->after('tmt_kgb_terakhir');
            }

            if (!Schema::hasColumn('pegawai', 'tmt_jabatan_terakhir')) {
                $table->date('tmt_jabatan_terakhir')->nullable()->after('tmt_pangkat_terakhir');
            }

            if (!Schema::hasColumn('pegawai', 'status_hukdis')) {
                $table->boolean('status_hukdis')->default(false)->after('status_aktif');
            }

            if (!Schema::hasColumn('pegawai', 'nilai_skp_tahun_1')) {
                $table->string('nilai_skp_tahun_1', 30)->nullable()->after('status_hukdis');
            }

            if (!Schema::hasColumn('pegawai', 'nilai_skp_tahun_2')) {
                $table->string('nilai_skp_tahun_2', 30)->nullable()->after('nilai_skp_tahun_1');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            if (Schema::hasColumn('pegawai', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }

            $columns = [
                'kategori_jabatan',
                'urutan_golongan',
                'tmt_pangkat_terakhir',
                'tmt_jabatan_terakhir',
                'status_hukdis',
                'nilai_skp_tahun_1',
                'nilai_skp_tahun_2',
            ];

            $existing = array_values(array_filter($columns, fn (string $col) => Schema::hasColumn('pegawai', $col)));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
