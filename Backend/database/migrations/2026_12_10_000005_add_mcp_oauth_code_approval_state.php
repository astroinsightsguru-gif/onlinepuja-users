<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mcp_oauth_codes') && ! Schema::hasColumn('mcp_oauth_codes', 'approved_at')) {
            Schema::table('mcp_oauth_codes', function (Blueprint $table) {
                $table->timestamp('approved_at')->nullable()->after('used_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('mcp_oauth_codes') && Schema::hasColumn('mcp_oauth_codes', 'approved_at')) {
            Schema::table('mcp_oauth_codes', function (Blueprint $table) {
                $table->dropColumn('approved_at');
            });
        }
    }
};
