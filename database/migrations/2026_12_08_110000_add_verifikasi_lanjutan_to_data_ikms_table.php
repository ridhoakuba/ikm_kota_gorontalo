<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hasil Verifikasi Lanjutan & Legalitas oleh Bidang Industri.
     * Status: ada | proses | tidak_ada (NULL = belum diverifikasi lanjutan).
     */
    public function up(): void
    {
        Schema::table('data_ikms', function (Blueprint $table) {
            $table->string('status_bpom', 20)->nullable();
            $table->string('nomor_bpom')->nullable();
            $table->string('status_pirt', 20)->nullable();
            $table->string('nomor_pirt')->nullable();
            $table->string('status_halal', 20)->nullable();
            $table->string('nomor_halal')->nullable();
            $table->text('catatan_industri')->nullable();
            $table->timestamp('verified_industri_at')->nullable();
            $table->unsignedBigInteger('verified_industri_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('data_ikms', function (Blueprint $table) {
            $table->dropColumn([
                'status_bpom', 'nomor_bpom', 'status_pirt', 'nomor_pirt',
                'status_halal', 'nomor_halal', 'catatan_industri',
                'verified_industri_at', 'verified_industri_by',
            ]);
        });
    }
};
