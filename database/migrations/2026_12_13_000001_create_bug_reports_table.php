<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hanya membuat tabel baru `bug_reports`. Tidak mengubah tabel lain.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bug_reports', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('name', 150);
            $table->string('email');
            $table->string('phone', 30);
            $table->string('title');
            $table->string('scope', 50)->index();
            $table->string('severity', 10)->index();
            $table->text('vulnerable_path');
            $table->text('description');
            $table->text('impact');
            $table->text('recommendation');
            $table->json('attachments')->nullable();
            $table->string('status', 30)->default('new')->index();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Rollback tidak boleh menghapus laporan yang sudah masuk.
        if (Schema::hasTable('bug_reports') && DB::table('bug_reports')->exists()) {
            throw new RuntimeException('Tabel bug_reports berisi data. Backup dan kosongkan dulu sebelum rollback.');
        }

        Schema::dropIfExists('bug_reports');
    }
};
