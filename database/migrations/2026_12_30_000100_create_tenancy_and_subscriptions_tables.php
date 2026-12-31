<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('contact_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('website')->nullable();
            $table->string('industry', 120)->nullable();
            $table->unsignedInteger('storage_limit_mb')->default(50);
            $table->unsignedBigInteger('storage_used_bytes')->default(0);
            $table->string('status', 20)->default('ACTIVE')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 24)->default('CLIENT_ADMIN');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['tenant_id', 'user_id']);
            $table->index(['user_id', 'tenant_id']);
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('price_cents')->default(0);
            $table->string('currency', 8)->default('INR');
            $table->string('billing_cycle', 20)->default('YEARLY'); // MONTHLY, YEARLY, LIFETIME
            $table->unsignedInteger('max_cards')->default(1);
            $table->unsignedInteger('max_smart_links')->default(2);
            $table->unsignedInteger('max_nfc_devices')->default(1);
            $table->unsignedInteger('storage_mb')->default(50);
            $table->boolean('includes_digital_card')->default(true);
            $table->boolean('includes_smart_links')->default(true);
            $table->boolean('includes_nfc')->default(true);
            $table->unsignedSmallInteger('grace_period_days')->default(7);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('plans')->restrictOnDelete();
            $table->string('status', 20)->default('ACTIVE')->index(); // ACTIVE, EXPIRED, CANCELLED, PENDING
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->string('payment_reference', 120)->nullable();
            $table->unsignedInteger('amount_paid_cents')->default(0);
            $table->string('currency', 8)->default('INR');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['status', 'ends_at']);
        });

        Schema::create('subscription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->string('product_type', 40); // DIGITAL_CARD, NFC_CARD, GOOGLE_REVIEW_STAND, INSTAGRAM_CARD, WHATSAPP_CARD, CUSTOM_SMART_LINK, QR_PACK
            $table->string('label', 120);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedInteger('unit_price_cents')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_items');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('tenants');
    }
};
