<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Template;
use Illuminate\Database\Seeder;

class CoreCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'key' => 'prestige',
                'name' => 'Prestige',
                'description' => 'Warm cream editorial layout with burnt copper accents, serif typography, organic portrait framing, and visual service cards.',
                'default_palette' => [
                    'primary' => '#B64C17',
                    'secondary' => '#382418',
                    'accent' => '#C9632B',
                    'background' => '#F4EBDE',
                    'surface' => '#EAE0D2',
                    'text' => '#302923',
                ],
                'supported_sections' => ['hero', 'actions', 'services', 'about', 'gallery', 'enquiry', 'socials'],
                'preview_image' => '/assets/images/demo/portrait-prestige.webp',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'key' => 'elite',
                'name' => 'Elite',
                'description' => 'Near-black luxury executive design with full-bleed cinematic hero portrait, crisp gold borders, compact action tiles, and editorial company block.',
                'default_palette' => [
                    'primary' => '#DFC17D',
                    'secondary' => '#1B1B1B',
                    'accent' => '#DFC17D',
                    'background' => '#10100F',
                    'surface' => '#1B1B1B',
                    'text' => '#D2D2D2',
                ],
                'supported_sections' => ['hero', 'actions', 'about', 'services', 'gallery', 'enquiry', 'socials'],
                'preview_image' => '/assets/images/demo/portrait-elite.webp',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'key' => 'nova',
                'name' => 'Nova',
                'description' => 'Modern soft blue-white layout with deep navy typography, bold royal blue portrait panel, dual feature tiles, and work insights gallery.',
                'default_palette' => [
                    'primary' => '#2343AD',
                    'secondary' => '#172A69',
                    'accent' => '#1D3A9C',
                    'background' => '#EDF1FA',
                    'surface' => '#DFE6F4',
                    'text' => '#10204A',
                ],
                'supported_sections' => ['hero', 'actions', 'feature_tiles', 'services', 'gallery', 'about', 'enquiry', 'socials'],
                'preview_image' => '/assets/images/demo/portrait-nova.webp',
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($templates as $tpl) {
            Template::updateOrCreate(['key' => $tpl['key']], $tpl);
        }

        $plans = [
            [
                'name' => 'Review & Social Stand',
                'slug' => 'review-stand',
                'description' => 'Ideal for cafés, clinics, salons, and retail stores needing Google Review or Instagram NFC smart links without a visiting card.',
                'price_cents' => 149900,
                'currency' => 'INR',
                'billing_cycle' => 'YEARLY',
                'max_cards' => 0,
                'max_smart_links' => 3,
                'max_nfc_devices' => 3,
                'storage_mb' => 20,
                'includes_digital_card' => false,
                'includes_smart_links' => true,
                'includes_nfc' => true,
                'grace_period_days' => 7,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Professional Card',
                'slug' => 'professional-card',
                'description' => 'One custom digital visiting card with all three templates, QR code, vCard, enquiries, analytics, and one NFC smart link.',
                'price_cents' => 249900,
                'currency' => 'INR',
                'billing_cycle' => 'YEARLY',
                'max_cards' => 2,
                'max_smart_links' => 5,
                'max_nfc_devices' => 2,
                'storage_mb' => 50,
                'includes_digital_card' => true,
                'includes_smart_links' => true,
                'includes_nfc' => true,
                'grace_period_days' => 14,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Executive Business',
                'slug' => 'executive-business',
                'description' => 'Multi-card team package with up to 10 digital visiting cards, 25 smart links, NFC inventory, and expanded media storage.',
                'price_cents' => 599900,
                'currency' => 'INR',
                'billing_cycle' => 'YEARLY',
                'max_cards' => 10,
                'max_smart_links' => 25,
                'max_nfc_devices' => 15,
                'storage_mb' => 150,
                'includes_digital_card' => true,
                'includes_smart_links' => true,
                'includes_nfc' => true,
                'grace_period_days' => 14,
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['slug' => $plan['slug']], $plan);
        }

        $settings = [
            ['key' => 'brand_name', 'value' => 'TapLoop Cards', 'group' => 'general'],
            ['key' => 'support_email', 'value' => 'support@taploopcards.example', 'group' => 'general'],
            ['key' => 'support_phone', 'value' => '+91 98000 00000', 'group' => 'general'],
            ['key' => 'default_currency', 'value' => 'INR', 'group' => 'billing'],
            ['key' => 'default_storage_mb', 'value' => '50', 'group' => 'storage'],
            ['key' => 'allow_public_enquiries', 'value' => '1', 'group' => 'security'],
            ['key' => 'log_retention_days', 'value' => '90', 'group' => 'maintenance'],
        ];

        foreach ($settings as $setting) {
            PlatformSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
