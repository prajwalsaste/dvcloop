<?php

namespace App\Services\Card;

use App\Models\CardRevision;
use App\Models\DigitalCard;

class CardSnapshotService
{
    public const EDITABLE_FIELDS = [
        'full_name', 'designation', 'company_name', 'tagline', 'bio',
        'company_description', 'about_heading', 'about_cta_label', 'about_cta_url',
        'services_heading', 'work_heading', 'connect_heading',
        'consultation_label', 'consultation_url', 'consultation_description',
        'services_tile_description', 'google_review_url', 'website_url',
        'location_label', 'address', 'google_maps_url',
        'custom_cta_label', 'custom_cta_url',
        'profile_photo_position', 'cover_photo_position',
        'primary_color', 'secondary_color', 'accent_color', 'background_color', 'text_color',
    ];

    public function captureSnapshot(DigitalCard $card): array
    {
        $card->loadMissing(['template', 'contacts', 'socialLinks', 'services', 'sections']);

        $data = [];
        foreach (self::EDITABLE_FIELDS as $field) {
            $data[$field] = $card->{$field};
        }

        return [
            'template_key' => $card->template?->key ?? 'prestige',
            'fields' => $data,
            'media' => [
                'profile_photo_path' => $card->profile_photo_path,
                'cover_photo_path' => $card->cover_photo_path,
                'company_logo_path' => $card->company_logo_path,
                'about_photo_path' => $card->about_photo_path,
            ],
            'contacts' => $card->contacts->map(fn ($c) => [
                'type' => $c->type,
                'label' => $c->label,
                'value' => $c->value,
                'is_primary' => $c->is_primary,
                'sort_order' => $c->sort_order,
                'is_active' => $c->is_active,
            ])->values()->all(),
            'social_links' => $card->socialLinks->map(fn ($s) => [
                'platform' => $s->platform,
                'label' => $s->label,
                'url' => $s->url,
                'sort_order' => $s->sort_order,
                'is_active' => $s->is_active,
            ])->values()->all(),
            'services' => $card->services->map(fn ($sv) => [
                'item_type' => $sv->item_type ?? 'service',
                'title' => $sv->title,
                'description' => $sv->description,
                'price' => $sv->price,
                'image_path' => $sv->image_path,
                'image_fit' => $sv->image_fit ?? 'cover',
                'image_position' => $sv->image_position ?? 'center center',
                'url' => $sv->url,
                'sort_order' => $sv->sort_order,
                'is_active' => $sv->is_active,
            ])->values()->all(),
            'sections' => $card->sections->map(fn ($sec) => [
                'section_key' => $sec->section_key,
                'label' => $sec->label,
                'is_enabled' => $sec->is_enabled,
                'sort_order' => $sec->sort_order,
            ])->values()->all(),
        ];
    }

    public function recordRevision(DigitalCard $card, string $type, ?int $userId = null): CardRevision
    {
        $version = ((int) $card->revisions()->max('version')) + 1;
        $snapshot = $this->captureSnapshot($card);

        return CardRevision::create([
            'digital_card_id' => $card->id,
            'tenant_id' => $card->tenant_id,
            'version' => $version,
            'type' => $type,
            'template_key' => $snapshot['template_key'],
            'snapshot' => $snapshot,
            'created_by' => $userId,
        ]);
    }
}
