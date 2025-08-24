<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('whatsapp_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('session_id')->unique();
            $table->string('phone_number')->nullable();
            $table->string('name')->nullable();
            $table->enum('status', ['pending', 'authenticated', 'ready', 'disconnected', 'failed'])->default('pending');
            $table->text('qr_code')->nullable();
            $table->timestamp('last_seen')->nullable();
            $table->json('session_data')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('session_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('whatsapp_sessions');
    }
};
