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
        Schema::create('import_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('jenis_import', 40);
            $table->string('nama_file_asli', 255);
            $table->string('format_file', 10);
            $table->unsignedBigInteger('ukuran_bytes')->default(0);
            $table->string('mode_import', 30)->default('MIGRASI');
            $table->unsignedInteger('total_baris')->default(0);
            $table->unsignedInteger('baris_dibuat')->default(0);
            $table->unsignedInteger('baris_diperbarui')->default(0);
            $table->unsignedInteger('baris_dilewati')->default(0);
            $table->unsignedInteger('baris_error')->default(0);
            $table->string('status', 20)->default('SELESAI');
            $table->json('ringkasan_json')->nullable();
            $table->foreignUuid('diimpor_oleh')->constrained('anggota')->restrictOnDelete();
            $table->timestamps();

            $table->index(['jenis_import', 'created_at']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('import_logs');
    }
};
