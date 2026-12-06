<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitors', function (Blueprint $table): void {
            $table->json('headers')->nullable();
            $table->string('auth_type', 20)->default('none');
            $table->string('auth_username', 255)->nullable();
            $table->string('auth_password', 2048)->nullable();
            $table->json('post_body')->nullable();
            $table->integer('max_response_time_ms')->nullable();
            $table->string('expected_body', 10000)->nullable();
            $table->string('expected_body_regex', 10000)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table): void {
            $table->dropColumn([
                'headers',
                'auth_type',
                'auth_username',
                'auth_password',
                'post_body',
                'max_response_time_ms',
                'expected_body',
                'expected_body_regex',
            ]);
        });
    }
};
