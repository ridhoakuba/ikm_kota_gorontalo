<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pastikan kolom nib mampu menampung string unik (varchar 255)
     * serta kolom nama_usaha, nama_pemilik, alamat, dan jenis_usaha memiliki nilai default aman.
     */
    public function up(): void
    {
        Schema::table('data_ikms', function (Blueprint $table) {
            $table->string('nib', 255)->nullable()->change();
            $table->string('nama_usaha', 255)->default('-')->change();
            $table->string('nama_pemilik', 255)->default('-')->change();
            $table->string('alamat', 500)->default('-')->change();
            $table->string('jenis_usaha', 255)->default('-')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('data_ikms', function (Blueprint $table) {
            $table->string('nama_usaha', 255)->change();
            $table->string('nama_pemilik', 255)->change();
            $table->text('alamat')->change();
            $table->string('jenis_usaha', 255)->change();
        });
    }
};

