<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('checks', function (Blueprint $table): void {
            $table->foreignId('region_id')
                ->nullable()
                ->after('monitor_id');
        });

        Schema::table('checks', function (Blueprint $table): void {
            $table->foreign('region_id')
                ->nullable()
                ->references('id')
                ->on('monitor_regions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('checks', function (Blueprint $table): void {
            $table->dropForeign(['region_id']);
        });

        Schema::table('checks', function (Blueprint $table): void {
            $table->dropNullable('region_id');
        });
    }
};
