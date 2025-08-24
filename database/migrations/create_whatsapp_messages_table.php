<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_session_id')->constrained()->onDelete('cascade');
            $table->string('message_id')->unique();
            $table->string('from');
            $table->string('to');
            $table->text('body');
            $table->enum('type', ['text', 'image', 'audio', 'video', 'document', 'sticker', 'location', 'contact']);
            $table->enum('direction', ['incoming', 'outgoing']);
            $table->boolean('is_group')->default(false);
            $table->string('group_name')->nullable();
            $table->json('media_data')->nullable();
            $table->json('contact_data')->nullable();
            $table->json('location_data')->nullable();
            $table->boolean('is_forwarded')->default(false);
            $table->string('quoted_message_id')->nullable();
            $table->timestamp('message_timestamp');
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            $table->index(['whatsapp_session_id', 'direction']);
            $table->index(['from', 'message_timestamp']);
            $table->index('message_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};
