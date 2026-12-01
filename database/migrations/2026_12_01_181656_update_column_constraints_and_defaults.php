<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('edukasi')
            ->whereNull('gambar')
            ->orWhereRaw("TRIM(gambar) = ''")
            ->delete();

        Schema::table('edukasi', function (Blueprint $table): void {
            $table->string('gambar', 255)->nullable(false)->change();
        });

        Schema::table('jadwal', function (Blueprint $table): void {
            $table->string('lokasi', 255)->nullable()->default('Posyandu Jambu 77')->change();
        });

        DB::table('jenis_imunisasi')
            ->whereNull('deskripsi')
            ->update(['deskripsi' => '-']);

        Schema::table('jenis_imunisasi', function (Blueprint $table): void {
            $table->text('deskripsi')->nullable(false)->change();
        });

        DB::table('jenis_vitamin')
            ->whereNull('deskripsi')
            ->update(['deskripsi' => '-']);

        Schema::table('jenis_vitamin', function (Blueprint $table): void {
            $table->text('deskripsi')->nullable(false)->change();
        });

        DB::table('pengukuran')
            ->whereNull('lingkar_kepala')
            ->update(['lingkar_kepala' => 0]);

        DB::table('pengukuran')
            ->whereNull('lingkar_lengan_atas')
            ->update(['lingkar_lengan_atas' => 0]);

        DB::table('pengukuran')
            ->whereNull('z_score')
            ->update(['z_score' => 0]);

        Schema::table('pengukuran', function (Blueprint $table): void {
            $table->decimal('lingkar_kepala', 5, 2)->nullable(false)->change();
            $table->decimal('lingkar_lengan_atas', 5, 2)->nullable(false)->change();
            $table->decimal('z_score', 5, 2)->nullable(false)->change();
        });

        DB::table('users')
            ->whereNull('no_hp')
            ->update(['no_hp' => '-']);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('no_hp', 20)->nullable(false)->change();
        });

        $fallbackDate = now('Asia/Jakarta')->toDateString();

        $nullVerifications = DB::table('verifikasi')
            ->whereNull('tanggal_verifikasi')
            ->get(['id', 'pengukuran_id']);

        foreach ($nullVerifications as $verifikasi) {
            $tanggalPengukuran = DB::table('pengukuran')
                ->where('id', $verifikasi->pengukuran_id)
                ->value('tanggal_pengukuran');

            DB::table('verifikasi')
                ->where('id', $verifikasi->id)
                ->update([
                    'tanggal_verifikasi' => $tanggalPengukuran ?? $fallbackDate,
                ]);
        }

        Schema::table('verifikasi', function (Blueprint $table): void {
            $table->date('tanggal_verifikasi')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * Note: Edukasi rows deleted due to missing gambar cannot be restored on rollback.
     */
    public function down(): void
    {
        Schema::table('verifikasi', function (Blueprint $table): void {
            $table->date('tanggal_verifikasi')->nullable()->change();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->string('no_hp', 20)->nullable()->change();
        });

        Schema::table('pengukuran', function (Blueprint $table): void {
            $table->decimal('lingkar_kepala', 5, 2)->nullable()->change();
            $table->decimal('lingkar_lengan_atas', 5, 2)->nullable()->change();
            $table->decimal('z_score', 5, 2)->nullable()->change();
        });

        Schema::table('jenis_vitamin', function (Blueprint $table): void {
            $table->text('deskripsi')->nullable()->change();
        });

        Schema::table('jenis_imunisasi', function (Blueprint $table): void {
            $table->text('deskripsi')->nullable()->change();
        });

        Schema::table('jadwal', function (Blueprint $table): void {
            $table->string('lokasi', 255)->nullable()->default(null)->change();
        });

        Schema::table('edukasi', function (Blueprint $table): void {
            $table->string('gambar', 255)->nullable()->change();
        });
    }
};
