<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mcp_agent_tokens')) {
            Schema::create('mcp_agent_tokens', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('token_hash', 64)->unique();
                $table->json('scopes');
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();

                $table->index(['revoked_at', 'expires_at']);
            });
        }

        if (! Schema::hasTable('mcp_tool_audits')) {
            Schema::create('mcp_tool_audits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('token_id')->nullable()->index();
                $table->string('client_name', 120)->nullable();
                $table->string('tool_name', 120);
                $table->string('status', 24);
                $table->json('arguments')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['tool_name', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_tool_audits');
        Schema::dropIfExists('mcp_agent_tokens');
    }
};
