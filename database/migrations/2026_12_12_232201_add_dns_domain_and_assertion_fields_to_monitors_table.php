<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->string('dns_record_type', 10)->default('A');
            $table->string('expected_dns_value', 500)->nullable();
            $table->timestamp('domain_expires_at')->nullable();
            $table->unsignedSmallInteger('domain_expiry_threshold_days')->default(30);
            $table->json('expected_response_headers')->nullable();
            $table->string('json_path', 255)->nullable();
            $table->string('json_expected', 500)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropColumn([
                'dns_record_type',
                'expected_dns_value',
                'domain_expires_at',
                'domain_expiry_threshold_days',
                'expected_response_headers',
                'json_path',
                'json_expected',
            ]);
        });
    }
};
