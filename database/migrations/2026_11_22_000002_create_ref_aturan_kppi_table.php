<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ref_aturan_kppi')) {
            return;
        }

        Schema::create('ref_aturan_kppi', function (Blueprint $table) {
            $table->id();
            $table->string('jenjang_pendidikan', 30)->index();
            $table->unsignedTinyInteger('urutan_jenjang')->default(1);
            $table->string('min_golongan_asal', 10);
            $table->unsignedTinyInteger('urutan_golongan_asal');
            $table->string('max_golongan_asal', 10)->nullable();
            $table->unsignedTinyInteger('urutan_max_golongan_asal')->nullable();
            $table->string('golongan_tujuan', 10);
            $table->unsignedTinyInteger('urutan_golongan_tujuan');
            $table->unsignedSmallInteger('min_masa_kerja_bulan')->default(12);
            $table->unsignedSmallInteger('min_masa_jabatan_bulan')->nullable();
            $table->string('kategori_jabatan', 20)->nullable()->index();
            $table->string('jenis_pembiayaan', 30)->nullable()->index();
            $table->boolean('wajib_upkp')->default(true);
            $table->boolean('wajib_pak')->default(false);
            $table->boolean('wajib_uraian_tugas')->default(true);
            $table->string('status_aturan', 30)->default('AKTIF')->index();
            $table->string('dasar_hukum')->nullable();
            $table->text('catatan_aturan')->nullable();
            $table->boolean('is_aktif')->default(true)->index();
            $table->timestamps();

            $table->index(['jenjang_pendidikan', 'kategori_jabatan', 'jenis_pembiayaan', 'is_aktif'], 'idx_ref_kppi_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ref_aturan_kppi');
    }
};
