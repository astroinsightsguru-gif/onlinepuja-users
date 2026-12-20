<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mcp_code_proposals')) {
            return;
        }

        Schema::create('mcp_code_proposals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('token_id')->nullable()->index();
            $table->string('client_name', 120)->nullable();
            $table->string('title', 160);
            $table->text('summary');
            $table->longText('changes');
            $table->string('status', 24)->default('pending');
            $table->string('reviewer', 120)->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_code_proposals');
    }
};
