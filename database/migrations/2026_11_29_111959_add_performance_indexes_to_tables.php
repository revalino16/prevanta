<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // pengukuran: composite index untuk query filter per-balita dan per-tanggal (tren 6 bulan)
        Schema::table('pengukuran', function (Blueprint $table): void {
            $table->index(['balita_id', 'tanggal_pengukuran'], 'pengukuran_balita_tanggal_index');
            $table->index('status_pertumbuhan', 'pengukuran_status_pertumbuhan_index');
            $table->index('tanggal_pengukuran', 'pengukuran_tanggal_index');
        });

        // verifikasi: index untuk filter status dan lookup by pengukuran_id
        Schema::table('verifikasi', function (Blueprint $table): void {
            $table->index(['status', 'pengukuran_id'], 'verifikasi_status_pengukuran_index');
        });

        // jadwal: index pada kolom tanggal untuk filter / sorting
        Schema::table('jadwal', function (Blueprint $table): void {
            $table->index('tanggal', 'jadwal_tanggal_index');
        });
    }

    public function down(): void
    {
        Schema::table('pengukuran', function (Blueprint $table): void {
            $table->dropIndex('pengukuran_balita_tanggal_index');
            $table->dropIndex('pengukuran_status_pertumbuhan_index');
            $table->dropIndex('pengukuran_tanggal_index');
        });

        Schema::table('verifikasi', function (Blueprint $table): void {
            $table->dropIndex('verifikasi_status_pengukuran_index');
        });

        Schema::table('jadwal', function (Blueprint $table): void {
            $table->dropIndex('jadwal_tanggal_index');
        });
    }
};
