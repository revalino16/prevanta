<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_device_tokens', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('users_id');
            $table->string('fcm_token', 255)->unique();
            $table->string('platform', 20)->default('android');
            $table->string('device_name', 100)->nullable();
            $table->string('preferred_sound', 40)->default('prevanta_chime');
            $table->json('reminder_preferences')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index(['users_id', 'is_active'], 'idx_device_tokens_user_active');
            $table->foreign('users_id', 'fk_device_tokens_users')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_device_tokens');
    }
};