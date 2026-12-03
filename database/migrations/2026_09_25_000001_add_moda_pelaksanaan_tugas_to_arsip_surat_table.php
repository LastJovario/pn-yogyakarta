<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('arsip_surat', function (Blueprint $table) {
            $table->string('moda_pelaksanaan_tugas', 20)
                ->default('offline')
                ->after('file_path_docx')
                ->index();
        });
    }

    public function down(): void
    {
        Schema::table('arsip_surat', function (Blueprint $table) {
            $table->dropIndex(['moda_pelaksanaan_tugas']);
            $table->dropColumn('moda_pelaksanaan_tugas');
        });
    }
};
