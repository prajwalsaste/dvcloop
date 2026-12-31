<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'tenant_id', 'template_id', 'slug', 'status', 'full_name', 'designation',
    'company_name', 'tagline', 'bio', 'company_description', 'about_heading',
    'about_cta_label', 'about_cta_url', 'services_heading', 'work_heading',
    'connect_heading', 'consultation_label', 'consultation_url',
    'consultation_description', 'services_tile_description',
    'google_review_url', 'website_url', 'location_label', 'address',
    'google_maps_url', 'custom_cta_label', 'custom_cta_url',
    'profile_photo_path', 'profile_photo_position', 'cover_photo_path', 'cover_photo_position',
    'company_logo_path', 'about_photo_path', 'primary_color', 'secondary_color', 'accent_color',
    'background_color', 'text_color', 'draft_payload', 'has_unpublished_changes',
    'view_count_total', 'current_revision', 'published_at',
])]
class DigitalCard extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'draft_payload' => 'array',
            'has_unpublished_changes' => 'boolean',
            'view_count_total' => 'integer',
            'current_revision' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(CardRevision::class)->orderByDesc('version');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(CardContact::class)->orderBy('sort_order')->orderBy('id');
    }

    public function activeContacts(): HasMany
    {
        return $this->contacts()->where('is_active', true);
    }

    public function socialLinks(): HasMany
    {
        return $this->hasMany(CardSocialLink::class)->orderBy('sort_order')->orderBy('id');
    }

    public function activeSocialLinks(): HasMany
    {
        return $this->socialLinks()->where('is_active', true);
    }

    public function services(): HasMany
    {
        return $this->hasMany(CardService::class)->orderBy('sort_order')->orderBy('id');
    }

    public function activeServices(): HasMany
    {
        return $this->services()->where('is_active', true);
    }

    public function media(): HasMany
    {
        return $this->hasMany(CardMedia::class)->orderBy('sort_order')->orderBy('id');
    }

    public function galleryMedia(): HasMany
    {
        return $this->media()->where('collection', 'gallery');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(CardSection::class)->orderBy('sort_order')->orderBy('id');
    }

    public function smartLinks(): HasMany
    {
        return $this->hasMany(SmartLink::class);
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class)->latest();
    }

    public function publicUrl(): string
    {
        return route('public.card', ['slug' => $this->slug]);
    }

    public function isLive(): bool
    {
        return $this->status === 'PUBLISHED' && $this->tenant && $this->tenant->hasActiveSubscription();
    }

    public function effectivePalette(): array
    {
        $defaults = $this->template?->default_palette ?? [];
        return [
            'primary' => $this->primary_color ?: ($defaults['primary'] ?? '#B64C17'),
            'secondary' => $this->secondary_color ?: ($defaults['secondary'] ?? '#382418'),
            'accent' => $this->accent_color ?: ($defaults['accent'] ?? '#B64C17'),
            'background' => $this->background_color ?: ($defaults['background'] ?? '#F4EBDE'),
            'text' => $this->text_color ?: ($defaults['text'] ?? '#302923'),
        ];
    }

    public function primaryContact(string $type): ?string
    {
        $contacts = $this->relationLoaded('contacts')
            ? $this->contacts
            : $this->contacts()->get();

        $match = $contacts
            ->where('type', strtoupper($type))
            ->where('is_active', true)
            ->sortByDesc('is_primary')
            ->first();

        return $match?->value;
    }

    public function sectionEnabled(string $key): bool
    {
        $sections = $this->relationLoaded('sections')
            ? $this->sections
            : $this->sections()->get();

        $sec = $sections->firstWhere('section_key', $key);
        return $sec ? (bool) $sec->is_enabled : true;
    }
}
