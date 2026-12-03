<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('keluarga_pensiun')) {
            return;
        }

        Schema::create('keluarga_pensiun', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_pensiun')->cascadeOnDelete();
            $table->string('hubungan', 20)->index(); // ISTRI, SUAMI, ANAK
            $table->string('nama');
            $table->date('tanggal_lahir');
            $table->date('tanggal_nikah')->nullable();
            $table->string('pekerjaan_sekolah', 150)->nullable();
            $table->boolean('masih_sekolah')->default(false);
            $table->boolean('belum_menikah')->default(true);
            $table->boolean('status_tunjangan')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keluarga_pensiun');
    }
};
