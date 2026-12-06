<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_windows', function (Blueprint $table) {
            $table->timestamp('started_notified_at')->nullable()->after('ends_at');
            $table->timestamp('ended_notified_at')->nullable()->after('started_notified_at');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_windows', function (Blueprint $table) {
            $table->dropColumn(['started_notified_at', 'ended_notified_at']);
        });
    }
};
