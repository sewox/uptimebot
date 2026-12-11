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
            $table->string('visibility', 20)->default('public')->after('is_published');
            $table->string('logo_url')->nullable();
            $table->string('support_url')->nullable();
            $table->string('announcement', 500)->nullable();
            $table->string('footer_text', 500)->nullable();
            $table->boolean('show_uptime_bars')->default(true);
            $table->boolean('show_incident_history')->default(true);
            $table->boolean('show_maintenance')->default(true);
            $table->boolean('show_subscribe_form')->default(true);
            $table->boolean('show_powered_by')->default(true);
            $table->text('custom_css')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('status_pages', function (Blueprint $table) {
            $table->dropColumn([
                'visibility',
                'logo_url',
                'support_url',
                'announcement',
                'footer_text',
                'show_uptime_bars',
                'show_incident_history',
                'show_maintenance',
                'show_subscribe_form',
                'show_powered_by',
                'custom_css',
            ]);
        });
    }
};
