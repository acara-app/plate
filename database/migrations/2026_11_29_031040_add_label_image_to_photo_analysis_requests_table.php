<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photo_analysis_requests', function (Blueprint $table): void {
            $table->longText('label_image_base64')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('photo_analysis_requests', function (Blueprint $table): void {
            $table->dropColumn('label_image_base64');
        });
    }
};
