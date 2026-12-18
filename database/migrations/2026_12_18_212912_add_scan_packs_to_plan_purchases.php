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
            $table->foreignId('subscription_product_id')->nullable()->change();
            $table->string('stripe_payment_intent_id')->nullable()->unique();
            $table->boolean('livemode')->nullable();
            $table->timestamp('refunded_at')->nullable()->index();
        });

        Schema::table('snap_photo_requests', function (Blueprint $table): void {
            $table->foreignUlid('scan_pack_id')->nullable()->constrained('plan_purchases');
            $table->index(['scan_pack_id', 'status']);
        });
    }
};
