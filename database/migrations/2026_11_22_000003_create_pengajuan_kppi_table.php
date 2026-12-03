<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengajuan_kppi')) {
            return;
        }

        Schema::create('pengajuan_kppi', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_registrasi', 40)->unique();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kategori_jabatan_snapshot', 20)->index();
            $table->string('golongan_asal', 10);
            $table->string('golongan_tujuan', 10);
            $table->string('jenjang_ijazah_baru', 30)->index();
            $table->string('nama_perguruan_tinggi');
            $table->string('program_studi');
            $table->string('akreditasi_prodi', 50);
            $table->string('nomor_ijazah', 100);
            $table->date('tanggal_ijazah');
            $table->string('jenis_pembiayaan', 30)->index();
            $table->string('nilai_skp_tahun_1', 30);
            $table->string('nilai_skp_tahun_2', 30);
            $table->boolean('pak_memenuhi')->default(false);
            $table->text('uraian_tugas_ringkas')->nullable();
            $table->date('periode_tmt_usulan')->index();
            $table->boolean('wajib_upkp')->default(true);
            $table->string('status_pengajuan', 40)->default('DRAFT')->index();
            $table->text('catatan_revisi')->nullable();
            $table->string('nomor_surat_pengantar', 100)->nullable();
            $table->date('tanggal_kirim_pt')->nullable();
            $table->string('nomor_tracking_siasn', 100)->nullable();
            $table->json('dasar_hukum_evaluasi')->nullable();
            $table->json('ringkasan_evaluasi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_kppi');
    }
};
