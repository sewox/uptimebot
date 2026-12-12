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
        Schema::table('status_pages', function (Blueprint $table) {
            $table->string('password_hash')->nullable()->after('visibility');
        });

        Schema::table('status_page_monitor', function (Blueprint $table) {
            $table->string('override_status', 20)->nullable();
            $table->string('override_message', 500)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('status_pages', function (Blueprint $table) {
            $table->dropColumn('password_hash');
        });

        Schema::table('status_page_monitor', function (Blueprint $table) {
            $table->dropColumn(['override_status', 'override_message']);
        });
    }
};
