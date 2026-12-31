<?php

namespace App\Services\SmartLink;

use App\Models\SmartLink;
use Illuminate\Support\Str;

class SmartLinkResolver
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private const PLATFORM_HOSTS = [
        'instagram' => ['instagram.com', 'instagr.am'],
        'facebook' => ['facebook.com', 'fb.com', 'fb.me', 'm.facebook.com'],
        'linkedin' => ['linkedin.com', 'lnkd.in'],
        'youtube' => ['youtube.com', 'youtu.be', 'm.youtube.com'],
        'x' => ['x.com', 'twitter.com', 'mobile.twitter.com'],
        'github' => ['github.com'],
        'telegram' => ['t.me', 'telegram.me', 'telegram.org'],
        'whatsapp' => ['wa.me', 'api.whatsapp.com', 'chat.whatsapp.com'],
        'google_maps' => ['maps.google.com', 'goo.gl', 'maps.app.goo.gl', 'google.com', 'www.google.com'],
        'google_review' => ['g.page', 'search.google.com', 'google.com', 'www.google.com', 'goo.gl', 'maps.app.goo.gl'],
    ];

    public function generateUniqueCode(int $length = 8): string
    {
        $max = strlen(self::ALPHABET) - 1;
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= self::ALPHABET[random_int(0, $max)];
            }
            if (!SmartLink::withTrashed()->where('code', $code)->exists()) {
                return $code;
            }
        }

        return strtoupper(Str::random(10));
    }

    public function validateSafeUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }
        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        // Disallow control characters, backslashes, or protocol-relative URLs
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $trimmed) || str_starts_with($trimmed, '//')) {
            return null;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $host = parse_url($trimmed, PHP_URL_HOST);
        if (!$host || !filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return null;
        }

        return $trimmed;
    }

    /**
     * Validate a social/link URL and ensure its host matches the selected platform
     * (so e.g. an Instagram field rejects a github.com URL).
     *
     * @return array{ok:bool,url:?string,error:?string}
     */
    public function validatePlatformUrl(string $platform, ?string $rawUrl): array
    {
        $raw = trim((string) $rawUrl);
        if ($raw === '') {
            return ['ok' => false, 'url' => null, 'error' => 'Please enter a URL for the ' . ucfirst(str_replace('_', ' ', $platform)) . ' link.'];
        }

        if ($platform === 'whatsapp') {
            $wa = $this->resolveWhatsAppUrl($raw);
            return $wa
                ? ['ok' => true, 'url' => $wa, 'error' => null]
                : ['ok' => false, 'url' => null, 'error' => 'WhatsApp must be a valid wa.me link or phone number with country code.'];
        }

        $safe = $this->validateSafeUrl($raw);
        if (!$safe) {
            return ['ok' => false, 'url' => null, 'error' => ucfirst(str_replace('_', ' ', $platform)) . ' URL must start with https:// or http://.'];
        }

        if (!isset(self::PLATFORM_HOSTS[$platform])) {
            return ['ok' => true, 'url' => $safe, 'error' => null];
        }

        $host = strtolower((string) parse_url($safe, PHP_URL_HOST));
        $hostNoWww = preg_replace('/^www\./', '', $host);

        foreach (self::PLATFORM_HOSTS[$platform] as $allowed) {
            if ($host === $allowed || $hostNoWww === $allowed || str_ends_with($hostNoWww, '.' . $allowed)) {
                return ['ok' => true, 'url' => $safe, 'error' => null];
            }
        }

        $pretty = ucfirst(str_replace('_', ' ', $platform));
        $expected = implode(' or ', array_slice(self::PLATFORM_HOSTS[$platform], 0, 2));
        return [
            'ok' => false,
            'url' => null,
            'error' => "The {$pretty} link must point to {$expected} (received host: {$hostNoWww}). Use Custom Link or the matching platform instead.",
        ];
    }

    public function buildDestinationUrl(SmartLink $link): ?string
    {
        $value = trim((string) $link->destination_value);

        return match ($link->destination_type) {
            'DIGITAL_CARD' => $this->resolveDigitalCardUrl($link),
            'WHATSAPP' => $this->resolveWhatsAppUrl($value),
            'GOOGLE_REVIEW', 'INSTAGRAM', 'FACEBOOK', 'LINKEDIN', 'WEBSITE', 'CUSTOM_URL' => $this->validateSafeUrl($value),
            default => null,
        };
    }

    public function resolveWhatsAppUrl(string $raw): ?string
    {
        if (str_starts_with(strtolower($raw), 'https://wa.me/') || str_starts_with(strtolower($raw), 'https://api.whatsapp.com/')) {
            return $this->validateSafeUrl($raw);
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if (strlen($digits) < 7 || strlen($digits) > 15) {
            return null;
        }

        return "https://wa.me/{$digits}";
    }

    private function resolveDigitalCardUrl(SmartLink $link): ?string
    {
        $card = $link->digitalCard;
        if (!$card || $card->status !== 'PUBLISHED') {
            return null;
        }
        return $card->publicUrl();
    }

    public function analyticsEventFor(SmartLink $link): string
    {
        return match ($link->destination_type) {
            'GOOGLE_REVIEW' => 'google_review',
            'INSTAGRAM' => 'instagram',
            'WHATSAPP' => 'whatsapp',
            'LINKEDIN' => 'linkedin',
            'WEBSITE' => 'website',
            default => $link->source_channel === 'QR' ? 'qr_scan' : 'tap',
        };
    }
}
