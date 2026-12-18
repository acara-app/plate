<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plan_purchases', function (Blueprint $table): void {
            $table->foreignId('scan_trial_id')->nullable()->constrained('snap_photo_periods')->nullOnDelete();
            $table->unsignedInteger('free_scans_used')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('plan_purchases', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('scan_trial_id');
            $table->dropColumn('free_scans_used');
        });
    }
};
