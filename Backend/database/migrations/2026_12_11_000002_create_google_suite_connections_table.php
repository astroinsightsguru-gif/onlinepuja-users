<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('google_suite_connections', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40)->unique();
            $table->string('google_email')->nullable();
            $table->text('access_token_enc')->nullable();
            $table->text('refresh_token_enc')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->text('scopes')->nullable();
            $table->string('status', 30)->default('connected');
            $table->timestamps();
        });
        Schema::create('google_suite_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event', 60);
            $table->string('provider', 40)->nullable();
            $table->string('actor_id')->nullable();
            $table->string('actor_email')->nullable();
            $table->string('google_email')->nullable();
            $table->json('details')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['provider', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_suite_audit_logs');
        Schema::dropIfExists('google_suite_connections');
    }
};
