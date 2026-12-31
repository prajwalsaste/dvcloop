<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('smart_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('code', 24)->unique();
            $table->string('label', 120);
            $table->string('destination_type', 30); // DIGITAL_CARD, GOOGLE_REVIEW, INSTAGRAM, WHATSAPP, FACEBOOK, LINKEDIN, WEBSITE, CUSTOM_URL
            $table->text('destination_value')->nullable();
            $table->foreignId('digital_card_id')->nullable()->constrained('digital_cards')->nullOnDelete();
            $table->string('source_channel', 16)->default('NFC'); // NFC, QR, DIRECT
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedBigInteger('click_count_total')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'is_active']);
            $table->index(['code', 'is_active']);
        });

        Schema::create('nfc_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->foreignId('smart_link_id')->nullable()->constrained('smart_links')->nullOnDelete();
            $table->string('device_code', 40)->unique();
            $table->string('public_code', 24)->unique();
            $table->string('product_type', 40); // DIGITAL_CARD, GOOGLE_REVIEW_CARD, GOOGLE_REVIEW_STAND, INSTAGRAM_CARD, WHATSAPP_CARD, CUSTOM_SMART_LINK
            $table->string('label', 120)->nullable();
            $table->string('status', 20)->default('UNASSIGNED')->index(); // UNASSIGNED, ACTIVE, INACTIVE, LOST, REPLACED
            $table->timestamp('activated_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['smart_link_id', 'status']);
        });

        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('digital_card_id')->nullable()->constrained('digital_cards')->nullOnDelete();
            $table->string('name', 120);
            $table->string('email', 160)->nullable();
            $table->string('phone', 40)->nullable();
            $table->text('message');
            $table->string('status', 20)->default('NEW')->index(); // NEW, CONTACTED, ARCHIVED
            $table->timestamps();

            $table->index(['tenant_id', 'status', 'created_at']);
        });

        Schema::create('daily_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->date('date');
            $table->string('entity_type', 24); // card, smart_link, nfc_device
            $table->unsignedBigInteger('entity_id');
            $table->string('event_type', 32);
            $table->unsignedInteger('count')->default(0);

            $table->unique(['date', 'entity_type', 'entity_id', 'event_type'], 'daily_analytics_unique');
            $table->index(['tenant_id', 'date']);
            $table->index(['tenant_id', 'event_type', 'date']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('action', 80)->index();
            $table->string('subject_type', 60)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['tenant_id', 'created_at']);
        });

        Schema::create('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->text('value')->nullable();
            $table->string('group', 40)->default('general')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('daily_analytics');
        Schema::dropIfExists('enquiries');
        Schema::dropIfExists('nfc_devices');
        Schema::dropIfExists('smart_links');
    }
};
