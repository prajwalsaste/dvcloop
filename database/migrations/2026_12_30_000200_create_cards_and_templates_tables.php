<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('templates', function (Blueprint $table) {
            $table->id();
            $table->string('key', 32)->unique(); // prestige, elite, nova
            $table->string('name', 80);
            $table->text('description')->nullable();
            $table->json('default_palette');
            $table->json('supported_sections');
            $table->string('preview_image')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('digital_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('template_id')->constrained('templates')->restrictOnDelete();
            $table->string('slug', 100)->unique();
            $table->string('status', 20)->default('DRAFT')->index(); // DRAFT, PUBLISHED, DISABLED
            $table->string('full_name', 120);
            $table->string('designation', 160)->nullable();
            $table->string('company_name', 160)->nullable();
            $table->string('tagline', 160)->nullable();
            $table->text('bio')->nullable();
            $table->text('company_description')->nullable();
            $table->string('about_heading', 80)->nullable();
            $table->string('about_cta_label', 60)->nullable();
            $table->string('about_cta_url')->nullable();
            $table->string('services_heading', 80)->nullable();
            $table->string('work_heading', 80)->nullable();
            $table->string('connect_heading', 80)->nullable();
            $table->string('consultation_label', 80)->nullable();
            $table->string('consultation_url')->nullable();
            $table->string('consultation_description', 200)->nullable();
            $table->string('services_tile_description', 200)->nullable();
            $table->string('google_review_url')->nullable();
            $table->string('website_url')->nullable();
            $table->string('location_label', 120)->nullable();
            $table->text('address')->nullable();
            $table->string('google_maps_url')->nullable();
            $table->string('custom_cta_label', 60)->nullable();
            $table->string('custom_cta_url')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('cover_photo_path')->nullable();
            $table->string('company_logo_path')->nullable();
            $table->string('about_photo_path')->nullable();
            $table->string('primary_color', 16)->nullable();
            $table->string('secondary_color', 16)->nullable();
            $table->string('accent_color', 16)->nullable();
            $table->string('background_color', 16)->nullable();
            $table->string('text_color', 16)->nullable();
            $table->json('draft_payload')->nullable();
            $table->boolean('has_unpublished_changes')->default(false);
            $table->unsignedBigInteger('view_count_total')->default(0);
            $table->unsignedInteger('current_revision')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'status']);
            $table->index(['slug', 'status']);
        });

        Schema::create('card_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('digital_card_id')->constrained('digital_cards')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('type', 20)->default('PUBLISHED'); // DRAFT, PUBLISHED
            $table->string('template_key', 32);
            $table->json('snapshot');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['digital_card_id', 'type', 'version']);
        });

        Schema::create('card_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('digital_card_id')->constrained('digital_cards')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('type', 20); // PHONE, WHATSAPP, EMAIL
            $table->string('label', 60)->nullable();
            $table->string('value', 160);
            $table->boolean('is_primary')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['digital_card_id', 'type', 'is_active']);
        });

        Schema::create('card_social_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('digital_card_id')->constrained('digital_cards')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('platform', 30); // instagram, linkedin, facebook, youtube, x, website, whatsapp, google_review, custom
            $table->string('label', 60);
            $table->string('url');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['digital_card_id', 'is_active', 'sort_order']);
        });

        Schema::create('card_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('digital_card_id')->constrained('digital_cards')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('title', 100);
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('url')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['digital_card_id', 'is_active', 'sort_order']);
        });

        Schema::create('card_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('digital_card_id')->constrained('digital_cards')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('collection', 24)->default('gallery'); // gallery, profile, cover, logo, about, service
            $table->string('path');
            $table->string('thumb_path')->nullable();
            $table->string('alt_text', 160)->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->string('mime_type', 60)->default('image/webp');
            $table->unsignedInteger('file_size')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['digital_card_id', 'collection', 'sort_order']);
            $table->index(['tenant_id', 'collection']);
        });

        Schema::create('card_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('digital_card_id')->constrained('digital_cards')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->string('section_key', 40);
            $table->string('label', 80);
            $table->boolean('is_enabled')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['digital_card_id', 'section_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_sections');
        Schema::dropIfExists('card_media');
        Schema::dropIfExists('card_services');
        Schema::dropIfExists('card_social_links');
        Schema::dropIfExists('card_contacts');
        Schema::dropIfExists('card_revisions');
        Schema::dropIfExists('digital_cards');
        Schema::dropIfExists('templates');
    }
};
