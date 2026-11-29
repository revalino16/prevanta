<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_notification_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('jadwal_id');
            $table->string('event_type', 30); // created, updated, cancelled, reminder_h3, reminder_h1, reminder_hari_h
            $table->date('scheduled_for_date');
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['jadwal_id', 'event_type', 'scheduled_for_date'],
                'uniq_jadwal_notif_log'
            );

            $table->foreign('jadwal_id', 'fk_jadwal_notif_logs_jadwal')
                ->references('id')
                ->on('jadwal')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_notification_logs');
    }
};