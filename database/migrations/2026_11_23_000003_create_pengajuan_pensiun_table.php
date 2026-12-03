<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengajuan_pensiun')) {
            return;
        }

        Schema::create('pengajuan_pensiun', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_registrasi', 40)->unique();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('jenis_pensiun', 30)->index(); // BUP, APS, UZUR, JANDA_DUDA
            $table->string('kategori_jabatan_snapshot', 30)->index();
            $table->unsignedTinyInteger('bup_usia');
            $table->string('dasar_hukum_bup');
            $table->date('tanggal_lahir_efektif');
            $table->date('tmt_pensiun')->index();
            $table->unsignedSmallInteger('masa_kerja_tahun')->default(0);
            $table->unsignedTinyInteger('masa_kerja_bulan')->default(0);
            $table->text('alamat_setelah_pensiun');
            $table->string('nomor_rekening_taspen', 60);
            $table->string('nama_bank_taspen', 100)->nullable();
            $table->text('alasan_pengajuan')->nullable();
            $table->string('status_pengajuan', 40)->default('DRAFT')->index();
            $table->text('catatan_revisi')->nullable();
            $table->string('nomor_surat_pengantar', 100)->nullable();
            $table->date('tanggal_kirim_pt')->nullable();
            $table->string('nomor_tracking_siasn', 100)->nullable();
            $table->json('ringkasan_evaluasi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_pensiun');
    }
};
