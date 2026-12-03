<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('log_approval_pensiun')) {
            return;
        }

        Schema::create('log_approval_pensiun', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_id')->constrained('pengajuan_pensiun')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('role_aktor', 50);
            $table->string('status_sebelumnya', 40)->nullable();
            $table->string('status_sesudah', 40)->index();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['pengajuan_id', 'created_at'], 'idx_log_pensiun_timeline');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_approval_pensiun');
    }
};
