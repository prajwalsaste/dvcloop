<?php

namespace App\Services\Card;

use App\Models\CardContact;
use App\Models\CardMedia;
use App\Models\CardSection;
use App\Models\CardService;
use App\Models\CardSocialLink;
use App\Models\DigitalCard;
use App\Models\Template;
use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;

class CardCacheService
{
    public const TTL_SECONDS = 1800; // 30 minutes

    public function key(string $slug): string
    {
        return 'public_card:v2:' . strtolower($slug);
    }

    public function get(string $slug): ?array
    {
        // Store strictly plain scalar/array structures in cache (compatible with
        // Laravel 13's hardened unserialize allowed_classes=false, Redis JSON, etc.)
        $payload = Cache::remember($this->key($slug), self::TTL_SECONDS, function () use ($slug) {
            $card = DigitalCard::query()
                ->with([
                    'tenant',
                    'template',
                    'activeContacts',
                    'activeSocialLinks',
                    'activeServices',
                    'galleryMedia',
                    'sections',
                ])
                ->where('slug', $slug)
                ->first();

            if (!$card) {
                return ['state' => 'not_found'];
            }

            if ($card->status !== 'PUBLISHED') {
                return ['state' => 'inactive', 'reason' => 'unpublished', 'card_name' => $card->full_name];
            }

            if (!$card->tenant || $card->tenant->status !== 'ACTIVE') {
                return ['state' => 'inactive', 'reason' => 'suspended', 'card_name' => $card->full_name];
            }

            if (!$card->tenant->hasActiveSubscription()) {
                return ['state' => 'inactive', 'reason' => 'expired', 'card_name' => $card->full_name];
            }

            return [
                'state' => 'live',
                'card_id' => $card->id,
                'tenant_id' => $card->tenant_id,
                'template_key' => $card->template?->key ?? 'prestige',
                'card_attrs' => $card->getAttributes(),
                'tenant_attrs' => $card->tenant->getAttributes(),
                'template_attrs' => $card->template?->getAttributes(),
                'contacts' => $card->activeContacts->map(fn ($m) => $m->getAttributes())->values()->all(),
                'socials' => $card->activeSocialLinks->map(fn ($m) => $m->getAttributes())->values()->all(),
                'services' => $card->activeServices->map(fn ($m) => $m->getAttributes())->values()->all(),
                'gallery' => $card->galleryMedia->map(fn ($m) => $m->getAttributes())->values()->all(),
                'sections' => $card->sections->map(fn ($m) => $m->getAttributes())->values()->all(),
            ];
        });

        if (!$payload || ($payload['state'] ?? '') !== 'live') {
            return $payload;
        }

        // Hydrate lightweight read-only model graph from cached arrays (zero DB queries!)
        $card = (new DigitalCard())->newFromBuilder($payload['card_attrs']);

        if (!empty($payload['tenant_attrs'])) {
            $card->setRelation('tenant', (new Tenant())->newFromBuilder($payload['tenant_attrs']));
        }
        if (!empty($payload['template_attrs'])) {
            $card->setRelation('template', (new Template())->newFromBuilder($payload['template_attrs']));
        }

        $contacts = collect($payload['contacts'])->map(fn ($a) => (new CardContact())->newFromBuilder($a));
        $socials = collect($payload['socials'])->map(fn ($a) => (new CardSocialLink())->newFromBuilder($a));
        $services = collect($payload['services'])->map(fn ($a) => (new CardService())->newFromBuilder($a));
        $gallery = collect($payload['gallery'])->map(fn ($a) => (new CardMedia())->newFromBuilder($a));
        $sections = collect($payload['sections'])->map(fn ($a) => (new CardSection())->newFromBuilder($a));

        $card->setRelation('contacts', $contacts);
        $card->setRelation('activeContacts', $contacts);
        $card->setRelation('socialLinks', $socials);
        $card->setRelation('activeSocialLinks', $socials);
        $card->setRelation('services', $services);
        $card->setRelation('activeServices', $services);
        $card->setRelation('galleryMedia', $gallery);
        $card->setRelation('sections', $sections);

        return [
            'state' => 'live',
            'card_id' => $payload['card_id'],
            'tenant_id' => $payload['tenant_id'],
            'template_key' => $payload['template_key'],
            'card' => $card,
        ];
    }

    public function forget(string $slug): void
    {
        Cache::forget($this->key($slug));
    }

    public function forgetCard(DigitalCard $card, ?string $previousSlug = null): void
    {
        $this->forget($card->slug);
        if ($previousSlug && $previousSlug !== $card->slug) {
            $this->forget($previousSlug);
        }
    }
}
