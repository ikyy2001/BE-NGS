<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur cek status laporan: sertifikat, OTP email, dan log status.
 * Hanya menambah kolom/tabel; data laporan yang ada tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bug_reports', function (Blueprint $table) {
            $table->string('certificate_url', 500)->nullable();
            $table->timestamp('certificate_issued_at')->nullable();
        });

        Schema::create('bug_report_otps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bug_report_id')->constrained()->cascadeOnDelete();
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('failed_attempts')->default(0);
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('bug_report_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bug_report_id')->constrained()->cascadeOnDelete();
            $table->string('status', 30);
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bug_report_status_logs');
        Schema::dropIfExists('bug_report_otps');

        if (Schema::hasTable('bug_reports')) {
            Schema::table('bug_reports', function (Blueprint $table) {
                $table->dropColumn(['certificate_url', 'certificate_issued_at']);
            });
        }
    }
};
