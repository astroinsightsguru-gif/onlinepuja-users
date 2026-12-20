<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mcp_oauth_clients') && ! Schema::hasColumn('mcp_oauth_clients', 'redirect_uri')) {
            Schema::table('mcp_oauth_clients', function (Blueprint $table) {
                $table->text('redirect_uri')->nullable();
            });
        }

        if (Schema::hasTable('mcp_agent_tokens')) {
            Schema::table('mcp_agent_tokens', function (Blueprint $table) {
                if (! Schema::hasColumn('mcp_agent_tokens', 'refresh_token_hash')) {
                    $table->string('refresh_token_hash', 64)->nullable()->index();
                    $table->timestamp('refresh_expires_at')->nullable();
                }
            });
        }

        if (! Schema::hasTable('mcp_oauth_codes')) {
            Schema::create('mcp_oauth_codes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('oauth_client_id')->index();
                $table->string('code_hash', 64)->unique();
                $table->text('redirect_uri');
                $table->string('code_challenge', 128);
                $table->string('code_challenge_method', 8);
                $table->json('scopes');
                $table->text('state')->nullable();
                $table->timestamp('expires_at')->index();
                $table->timestamp('used_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_oauth_codes');
        if (Schema::hasTable('mcp_agent_tokens') && Schema::hasColumn('mcp_agent_tokens', 'refresh_token_hash')) {
            Schema::table('mcp_agent_tokens', function (Blueprint $table) {
                $table->dropColumn(['refresh_token_hash', 'refresh_expires_at']);
            });
        }
        if (Schema::hasTable('mcp_oauth_clients') && Schema::hasColumn('mcp_oauth_clients', 'redirect_uri')) {
            Schema::table('mcp_oauth_clients', function (Blueprint $table) {
                $table->dropColumn('redirect_uri');
            });
        }
    }
};
