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
        Schema::create('ref_gaji_pns', function (Blueprint $table) {
            $table->id();
            $table->string('golongan', 10);
            $table->unsignedSmallInteger('mkg');
            $table->decimal('gaji_pokok', 15, 2);
            $table->string('dasar_hukum')->default('PP No. 5 Tahun 2024');
            $table->timestamps();

            $table->unique(['golongan', 'mkg']);
            $table->index('golongan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ref_gaji_pns');
    }
};

