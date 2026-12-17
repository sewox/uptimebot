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
            $table->string('docker_endpoint', 2048)->nullable();
            $table->string('docker_container', 255)->nullable();
            $table->string('docker_expected_status', 20)->default('running');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropColumn(['docker_endpoint', 'docker_container', 'docker_expected_status']);
        });
    }
};
