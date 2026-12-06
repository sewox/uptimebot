<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->string('heartbeat_token', 64)->nullable()->unique()->after('last_error');
            $table->timestamp('last_ping_at')->nullable()->after('heartbeat_token');
            $table->unsignedInteger('heartbeat_grace_seconds')->default(300)->after('last_ping_at');
        });
    }

    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropUnique(['heartbeat_token']);
            $table->dropColumn(['heartbeat_token', 'last_ping_at', 'heartbeat_grace_seconds']);
        });
    }
};
