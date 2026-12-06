<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->unsignedSmallInteger('ssl_expiry_threshold_days')->default(14)->after('follow_redirects');
            $table->timestamp('ssl_expires_at')->nullable()->after('ssl_expiry_threshold_days');
            $table->string('ssl_issuer')->nullable()->after('ssl_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('monitors', function (Blueprint $table) {
            $table->dropColumn(['ssl_expiry_threshold_days', 'ssl_expires_at', 'ssl_issuer']);
        });
    }
};
