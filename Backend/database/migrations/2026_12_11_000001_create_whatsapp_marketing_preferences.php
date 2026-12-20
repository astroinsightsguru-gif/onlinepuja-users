<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_marketing_preferences')) return;
        Schema::create('whatsapp_marketing_preferences', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->unique();
            $table->boolean('opted_in')->default(false);
            $table->string('source', 80)->nullable();
            $table->timestamp('opted_in_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_marketing_preferences');
    }
};
