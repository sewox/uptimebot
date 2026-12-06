<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 20)->default('http');
            $table->string('url', 2048);
            $table->string('method', 10)->default('GET');
            $table->unsignedSmallInteger('expected_status_code')->default(200);
            $table->string('keyword')->nullable();
            $table->boolean('keyword_case_sensitive')->default(false);
            $table->unsignedSmallInteger('port')->nullable();
            $table->unsignedInteger('interval_seconds')->default(300);
            $table->unsignedSmallInteger('timeout_seconds')->default(30);
            $table->boolean('verify_ssl')->default(true);
            $table->boolean('follow_redirects')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('failure_threshold')->default(2);
            $table->unsignedTinyInteger('recovery_threshold')->default(1);
            $table->string('status', 20)->default('pending');
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamp('next_check_at')->nullable();
            $table->unsignedSmallInteger('last_status_code')->nullable();
            $table->unsignedInteger('last_response_time_ms')->nullable();
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->unsignedInteger('consecutive_successes')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'next_check_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitors');
    }
};
