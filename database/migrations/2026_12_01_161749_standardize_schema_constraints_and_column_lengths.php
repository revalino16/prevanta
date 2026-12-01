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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email', 255)->nullable(false)->change();
        });

        Schema::table('password_reset_otps', function (Blueprint $table): void {
            $table->string('email', 255)->nullable(false)->change();
        });

        Schema::table('orang_tua', function (Blueprint $table): void {
            $table->unique('users_id', 'orang_tua_users_id_unique');
            $table->string('nik', 16)->nullable(false)->change();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable(false)->change();
            $table->enum('hubungan_dengan_balita', ['orangtua', 'wali'])->nullable(false)->change();
        });

        Schema::table('balita', function (Blueprint $table): void {
            $table->string('nik', 16)->nullable(false)->change();
            $table->text('alamat')->nullable(false)->change();
        });

        Schema::table('edukasi', function (Blueprint $table): void {
            $table->enum('kategori', [
                'Gizi & MP-ASI',
                'Imunisasi & Pencegahan',
                'Stimulasi & Tumbuh Kembang',
                'Kebutuhan Khusus / GTM',
                'Kesehatan & Sanitasi',
            ])->nullable(false)->change();
        });

        Schema::table('pengukuran', function (Blueprint $table): void {
            $table->enum('posisi_pengukuran', ['terlentang', 'berdiri'])->nullable(false)->change();
            $table->enum('status_pertumbuhan', [
                'sangat pendek',
                'pendek',
                'normal',
            ])->nullable(false)->change();
        });

        Schema::table('verifikasi', function (Blueprint $table): void {
            $table->unique('pengukuran_id', 'verifikasi_pengukuran_id_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('verifikasi', function (Blueprint $table): void {
            $table->dropUnique('verifikasi_pengukuran_id_unique');
        });

        Schema::table('pengukuran', function (Blueprint $table): void {
            $table->enum('posisi_pengukuran', ['terlentang', 'berdiri'])->nullable()->change();
            $table->enum('status_pertumbuhan', [
                'sangat pendek',
                'pendek',
                'normal',
            ])->nullable()->change();
        });

        Schema::table('edukasi', function (Blueprint $table): void {
            $table->enum('kategori', [
                'Gizi & MP-ASI',
                'Imunisasi & Pencegahan',
                'Stimulasi & Tumbuh Kembang',
                'Kebutuhan Khusus / GTM',
                'Kesehatan & Sanitasi',
            ])->nullable()->change();
        });

        Schema::table('balita', function (Blueprint $table): void {
            $table->string('nik', 20)->nullable(false)->change();
            $table->text('alamat')->nullable()->change();
        });

        Schema::table('orang_tua', function (Blueprint $table): void {
            $table->dropUnique('orang_tua_users_id_unique');
            $table->string('nik', 20)->nullable(false)->change();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable()->change();
            $table->enum('hubungan_dengan_balita', ['orangtua', 'wali'])->nullable()->change();
        });

        Schema::table('password_reset_otps', function (Blueprint $table): void {
            $table->string('email', 100)->nullable(false)->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('email', 100)->nullable(false)->change();
        });
    }
};
