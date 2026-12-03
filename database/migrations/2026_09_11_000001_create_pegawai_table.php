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
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->string('nip', 18)->unique();
            $table->string('nama_lengkap');
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->default('L');
            $table->string('pangkat');
            $table->string('golongan', 10);
            $table->string('jabatan');
            $table->string('unit_kerja');
            $table->string('pendidikan_terakhir')->nullable();
            $table->enum('status_pegawai', ['PNS', 'CPNS', 'PPPK'])->default('PNS');
            $table->decimal('gaji_pokok_terakhir', 15, 2)->default(0);
            $table->unsignedSmallInteger('mkg_tahun_terakhir')->default(0);
            $table->unsignedSmallInteger('mkg_bulan_terakhir')->default(0);
            $table->date('tmt_kgb_terakhir')->nullable();
            $table->string('nomor_sk_terakhir')->nullable();
            $table->date('tanggal_sk_terakhir')->nullable();
            $table->string('pejabat_sk_terakhir')->nullable();
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();

            $table->index('golongan');
            $table->index('status_aktif');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pegawai');
    }
};

