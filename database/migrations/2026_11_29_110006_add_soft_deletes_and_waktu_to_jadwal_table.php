<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal', function (Blueprint $table) {
            if (! Schema::hasColumn('jadwal', 'waktu_mulai')) {
                $table->time('waktu_mulai')->nullable()->default('08:00:00')->after('tanggal');
            }
            if (! Schema::hasColumn('jadwal', 'waktu_selesai')) {
                $table->time('waktu_selesai')->nullable()->default('11:30:00')->after('waktu_mulai');
            }
            if (! Schema::hasColumn('jadwal', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    public function down(): void
    {
        Schema::table('jadwal', function (Blueprint $table) {
            if (Schema::hasColumn('jadwal', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
            if (Schema::hasColumn('jadwal', 'waktu_selesai')) {
                $table->dropColumn('waktu_selesai');
            }
            if (Schema::hasColumn('jadwal', 'waktu_mulai')) {
                $table->dropColumn('waktu_mulai');
            }
        });
    }
};