<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            if (!Schema::hasColumn('pegawai', 'tmt_cpns')) {
                $table->date('tmt_cpns')->nullable()->after('tmt_jabatan_terakhir');
            }

            if (!Schema::hasColumn('pegawai', 'jenjang_jft')) {
                $table->string('jenjang_jft', 40)->nullable()->after('kategori_jabatan')->index();
            }

            if (!Schema::hasColumn('pegawai', 'status_perkawinan')) {
                $table->string('status_perkawinan', 30)->nullable()->after('jenis_kelamin');
            }

            if (!Schema::hasColumn('pegawai', 'jumlah_anak_tertanggung')) {
                $table->unsignedTinyInteger('jumlah_anak_tertanggung')->default(0)->after('status_perkawinan');
            }

            if (!Schema::hasColumn('pegawai', 'nomor_rekening_taspen')) {
                $table->string('nomor_rekening_taspen', 60)->nullable()->after('pejabat_sk_terakhir');
            }

            if (!Schema::hasColumn('pegawai', 'alamat_pensiun')) {
                $table->text('alamat_pensiun')->nullable()->after('nomor_rekening_taspen');
            }

            if (!Schema::hasColumn('pegawai', 'bup_usia_tahun')) {
                $table->unsignedTinyInteger('bup_usia_tahun')->nullable()->after('alamat_pensiun');
            }

            if (!Schema::hasColumn('pegawai', 'dasar_hukum_bup')) {
                $table->string('dasar_hukum_bup')->nullable()->after('bup_usia_tahun');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            $columns = [
                'tmt_cpns',
                'jenjang_jft',
                'status_perkawinan',
                'jumlah_anak_tertanggung',
                'nomor_rekening_taspen',
                'alamat_pensiun',
                'bup_usia_tahun',
                'dasar_hukum_bup',
            ];

            $existing = array_values(array_filter($columns, fn (string $col) => Schema::hasColumn('pegawai', $col)));
            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
