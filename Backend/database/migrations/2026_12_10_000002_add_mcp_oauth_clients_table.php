<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mcp_oauth_clients')) {
            Schema::create('mcp_oauth_clients', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('client_id', 80)->unique();
                $table->string('client_secret_hash', 64);
                $table->json('scopes');
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
                $table->index('revoked_at');
            });
        }

        if (Schema::hasTable('mcp_agent_tokens') && ! Schema::hasColumn('mcp_agent_tokens', 'oauth_client_id')) {
            Schema::table('mcp_agent_tokens', function (Blueprint $table) {
                $table->unsignedBigInteger('oauth_client_id')->nullable()->after('id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mcp_agent_tokens') && Schema::hasColumn('mcp_agent_tokens', 'oauth_client_id')) {
            Schema::table('mcp_agent_tokens', function (Blueprint $table) {
                $table->dropColumn('oauth_client_id');
            });
        }

        Schema::dropIfExists('mcp_oauth_clients');
    }
};
