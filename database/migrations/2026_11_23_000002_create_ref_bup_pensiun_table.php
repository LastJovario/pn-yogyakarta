<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ref_bup_pensiun')) {
            return;
        }

        Schema::create('ref_bup_pensiun', function (Blueprint $table) {
            $table->id();
            $table->string('kode_aturan', 50)->unique();
            $table->string('kategori_jabatan', 30)->nullable()->index();
            $table->string('kata_kunci_jabatan')->nullable();
            $table->string('jenjang_jft', 40)->nullable()->index();
            $table->unsignedTinyInteger('usia_bup');
            $table->string('dasar_hukum');
            $table->text('catatan_aturan')->nullable();
            $table->unsignedSmallInteger('prioritas')->default(100)->index();
            $table->string('status_aturan', 30)->default('AKTIF')->index(); // AKTIF | REVIEW_MANUAL
            $table->boolean('is_aktif')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ref_bup_pensiun');
    }
};
