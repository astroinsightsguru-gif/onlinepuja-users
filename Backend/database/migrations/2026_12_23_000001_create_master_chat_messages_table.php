<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('master_chat_messages')) {
            Schema::create('master_chat_messages', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('user_key', 191)->index();
                $table->string('agent_id', 64)->nullable();
                $table->string('role', 16);
                $table->text('content');
                $table->timestamp('created_at')->nullable();

                $table->index(['user_key', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('master_chat_messages');
    }
};
