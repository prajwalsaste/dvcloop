<?php

namespace App\Services\Card;

use App\Models\DigitalCard;

class VCardService
{
    public function generate(DigitalCard $card): string
    {
        $card->loadMissing('contacts');

        $nameParts = preg_split('/\s+/', trim($card->full_name)) ?: [$card->full_name];
        $firstName = array_shift($nameParts) ?? '';
        $lastName = implode(' ', $nameParts);

        $lines = [
            'BEGIN:VCARD',
            'VERSION:3.0',
            'N:' . $this->escape($lastName) . ';' . $this->escape($firstName) . ';;;',
            'FN:' . $this->escape($card->full_name),
        ];

        if ($card->company_name) {
            $lines[] = 'ORG:' . $this->escape($card->company_name);
        }

        if ($card->designation) {
            $lines[] = 'TITLE:' . $this->escape($card->designation);
        }

        foreach ($card->contacts->where('is_active', true)->sortByDesc('is_primary') as $contact) {
            $val = trim((string) $contact->value);
            if ($val === '') {
                continue;
            }
            if ($contact->type === 'PHONE' || $contact->type === 'WHATSAPP') {
                $phone = preg_replace('/[^\d+\-\s()]/', '', $val);
                $label = $contact->type === 'WHATSAPP' ? 'CELL,VOICE' : 'WORK,VOICE';
                if ($phone !== '') {
                    $lines[] = "TEL;TYPE={$label}:" . $this->escape($phone);
                }
            } elseif ($contact->type === 'EMAIL' && filter_var($val, FILTER_VALIDATE_EMAIL)) {
                $lines[] = 'EMAIL;TYPE=INTERNET,WORK:' . $this->escape($val);
            }
        }

        if ($card->website_url && $this->isSafeHttpUrl($card->website_url)) {
            $lines[] = 'URL:' . $this->escape($card->website_url);
        }

        $cardUrl = $card->publicUrl();
        $lines[] = 'URL;TYPE=DIGITALCARD:' . $this->escape($cardUrl);

        if ($card->address) {
            $lines[] = 'ADR;TYPE=WORK:;;' . $this->escape($card->address) . ';;;;';
        }

        if ($card->bio) {
            $lines[] = 'NOTE:' . $this->escape(mb_substr(preg_replace('/\s+/', ' ', strip_tags($card->bio)), 0, 500));
        }

        $lines[] = 'REV:' . gmdate('Ymd\THis\Z', $card->updated_at?->timestamp ?? time());
        $lines[] = 'END:VCARD';

        return implode("\r\n", $lines) . "\r\n";
    }

    public function filename(DigitalCard $card): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9\-_]+/', '-', strtolower($card->slug ?: $card->full_name));
        return trim($clean ?: 'contact', '-') . '.vcf';
    }

    private function escape(string $value): string
    {
        // Strip CR/LF to prevent vCard line injection
        $value = str_replace(["\r\n", "\r", "\n"], ' ', $value);
        // Escape backslash, semicolon, and comma per RFC 2426 / 6350
        return str_replace(['\\', ';', ','], ['\\\\', '\;', '\,'], $value);
    }

    private function isSafeHttpUrl(string $url): bool
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }
}
