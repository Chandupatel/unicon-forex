<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_logs', function (Blueprint $table) {
            $table->id();

            // Who made the request (null for unauthenticated calls)
            $table->unsignedBigInteger('user_id')->nullable();

            // Which API version and module handled this request
            $table->string('version', 10)->default('v1');
            $table->string('module', 100)->nullable();

            // Request info
            $table->string('endpoint', 500);
            $table->string('method', 10);
            $table->json('request_payload')->nullable();

            // Response info
            $table->json('response_payload')->nullable();
            $table->smallInteger('status_code')->nullable();
            $table->text('error_message')->nullable();

            // Client info
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();

            // Timing
            $table->unsignedInteger('duration_ms')->nullable();

            $table->timestamps();

            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->index(['user_id', 'created_at']);
            $table->index('status_code');
            $table->index(['version', 'module']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_logs');
    }
};
