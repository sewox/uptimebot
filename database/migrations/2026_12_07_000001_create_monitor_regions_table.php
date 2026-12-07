<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitor_regions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('monitor_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('label', 80);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['monitor_id', 'is_active']);
        });

        DB::table('monitors')->orderBy('id')->chunkById(100, function ($monitors): void {
            foreach ($monitors as $monitor) {
                if (DB::table('monitor_regions')->where('monitor_id', $monitor->id)->exists()) {
                    continue;
                }

                DB::table('monitor_regions')->insert([
                    'monitor_id' => $monitor->id,
                    'code' => 'primary',
                    'label' => 'Primary',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_regions');
    }
};
