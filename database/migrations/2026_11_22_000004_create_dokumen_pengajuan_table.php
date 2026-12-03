<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('dokumen_pengajuan')) {
            return;
        }

        Schema::create('dokumen_pengajuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_kppi')->cascadeOnDelete();
            $table->string('kode_dokumen', 50);
            $table->string('nama_dokumen');
            $table->string('keterangan_dokumen')->nullable();
            $table->boolean('is_wajib')->default(true);
            $table->string('file_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('status_verifikasi', 30)->default('BELUM_UNGGAH')->index();
            $table->text('catatan_verifikator')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['pengajuan_id', 'kode_dokumen'], 'uq_dokumen_pengajuan_kode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_pengajuan');
    }
};
