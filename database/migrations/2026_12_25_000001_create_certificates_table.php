<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Hanya membuat tabel baru `certificates`. Tidak mengubah tabel lain. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->string('number', 100)->unique();
            // Kosong = sertifikat umum. Sertifikat tetap ada walau laporannya dihapus.
            $table->foreignId('bug_report_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('recipient_name', 150);
            $table->string('achievement');
            $table->string('drive_url', 500);
            $table->date('issued_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('certificates') && DB::table('certificates')->exists()) {
            throw new RuntimeException('Tabel certificates berisi data. Backup dan kosongkan dulu sebelum rollback.');
        }

        Schema::dropIfExists('certificates');
    }
};
