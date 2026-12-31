<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\CardContact;
use App\Models\CardMedia;
use App\Models\CardSection;
use App\Models\CardService;
use App\Models\CardSocialLink;
use App\Models\DailyAnalytics;
use App\Models\DigitalCard;
use App\Models\Enquiry;
use App\Models\Membership;
use App\Models\NfcDevice;
use App\Models\Plan;
use App\Models\SmartLink;
use App\Models\SubscriptionItem;
use App\Models\Template;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * DEVELOPMENT-ONLY DEMO SEEDER.
 * Never execute in production environments.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('DemoSeeder skipped in production environment.');
            return;
        }

        $subService = app(SubscriptionService::class);
        $templates = Template::query()->get()->keyBy('key');
        $proPlan = Plan::where('slug', 'professional-card')->firstOrFail();
        $execPlan = Plan::where('slug', 'executive-business')->firstOrFail();
        $reviewPlan = Plan::where('slug', 'review-stand')->firstOrFail();

        // 1. Super Admin
        $admin = User::updateOrCreate(
            ['email' => 'admin@taploop.local'],
            [
                'name' => 'Platform Admin',
                'phone' => '+91 98200 10001',
                'role' => User::ROLE_SUPER_ADMIN,
                'status' => 'ACTIVE',
                'password' => Hash::make('TapLoopAdmin!2026'),
                'email_verified_at' => now(),
            ]
        );

        // 2. Client 1 — Aarav Mehta Advisory (Prestige / Elite / Nova showcase cards)
        $tenant1 = Tenant::updateOrCreate(
            ['slug' => 'mehta-advisory'],
            [
                'name' => 'Mehta Growth Advisory',
                'contact_name' => 'Aarav Mehta',
                'email' => 'aarav@taploop.local',
                'phone' => '+91 98201 23456',
                'website' => 'https://mehtaadvisory.example',
                'industry' => 'Business Consulting',
                'storage_limit_mb' => 150,
                'status' => 'ACTIVE',
                'notes' => 'Showcase client account with all three approved visiting card templates.',
            ]
        );

        $client1User = User::updateOrCreate(
            ['email' => 'aarav@taploop.local'],
            [
                'name' => 'Aarav Mehta',
                'phone' => '+91 98201 23456',
                'role' => User::ROLE_CLIENT_ADMIN,
                'status' => 'ACTIVE',
                'password' => Hash::make('ClientDemo!2026'),
                'email_verified_at' => now(),
            ]
        );
        Membership::updateOrCreate(
            ['tenant_id' => $tenant1->id, 'user_id' => $client1User->id],
            ['role' => User::ROLE_CLIENT_ADMIN, 'is_primary' => true]
        );

        if (!$tenant1->subscriptions()->exists()) {
            $sub1 = $subService->createOrRenew($tenant1, $execPlan, [
                'starts_at' => now()->subDays(45),
                'ends_at' => now()->addMonths(10),
                'payment_reference' => 'DEMO-UPI-88412',
                'notes' => 'Annual Executive demo subscription.',
            ], $admin->id);
            SubscriptionItem::create([
                'subscription_id' => $sub1->id,
                'product_type' => 'NFC_CARD',
                'label' => 'Matte Black Metal NFC Card',
                'quantity' => 3,
                'unit_price_cents' => 99900,
            ]);
            SubscriptionItem::create([
                'subscription_id' => $sub1->id,
                'product_type' => 'GOOGLE_REVIEW_STAND',
                'label' => 'Acrylic Reception Review Stand',
                'quantity' => 1,
                'unit_price_cents' => 149900,
            ]);
        }

        // Card 1: Prestige
        $prestige = $this->seedCard(
            $tenant1,
            $templates['prestige'],
            'aarav-mehta',
            [
                'full_name' => 'Aarav Mehta',
                'designation' => 'Founder · business consultant',
                'company_name' => 'Mehta Growth Advisory',
                'tagline' => 'DIGITAL BUSINESS CARD',
                'bio' => 'I help founders and growing businesses build strategy, scale operations and achieve sustainable growth.',
                'company_description' => 'A growth advisory firm that partners with founders and business leaders to build, scale and optimize their businesses.',
                'about_heading' => 'About My Company',
                'about_cta_label' => 'Learn More',
                'about_cta_url' => 'https://mehtaadvisory.example/about',
                'services_heading' => 'Services',
                'work_heading' => 'Work & Insights',
                'connect_heading' => 'Connect With Me',
                'consultation_label' => 'Book a Consultation',
                'consultation_url' => 'https://mehtaadvisory.example/book',
                'consultation_description' => "Let's discuss your business goals and next steps.",
                'services_tile_description' => 'Strategy, growth, operations and business advisory.',
                'google_review_url' => 'https://g.page/r/mehta-advisory-demo/review',
                'website_url' => 'https://mehtaadvisory.example',
                'location_label' => 'Bandra Kurla Complex, Mumbai',
                'address' => 'Suite 402, Trade Centre, BKC, Mumbai 400051',
                'google_maps_url' => 'https://maps.google.com/?q=Bandra+Kurla+Complex+Mumbai',
                'profile_photo_path' => '/assets/images/demo/portrait-prestige.webp',
                'about_photo_path' => '/assets/images/demo/elite-boardroom.webp',
                'phone' => '+919820123456',
                'whatsapp' => '+919820123456',
                'email' => 'aarav@mehtaadvisory.example',
            ],
            [
                ['title' => 'Business Strategy', 'description' => 'Market positioning, annual planning, and unit-economics clarity for founder-led teams.', 'image_path' => '/assets/images/demo/service-strategy.webp'],
                ['title' => 'Growth & Scaling', 'description' => 'Revenue playbooks, sales funnels, and expansion readiness across new regions.', 'image_path' => '/assets/images/demo/service-growth.webp'],
                ['title' => 'Operations & Efficiency', 'description' => 'Workflow simplification, reporting cadences, and delegation systems.', 'image_path' => '/assets/images/demo/service-operations.webp'],
            ],
            [
                ['platform' => 'instagram', 'label' => 'Instagram', 'url' => 'https://instagram.com/mehtaadvisory'],
                ['platform' => 'linkedin', 'label' => 'LinkedIn', 'url' => 'https://linkedin.com/in/aaravmehta-demo'],
                ['platform' => 'website', 'label' => 'Website', 'url' => 'https://mehtaadvisory.example'],
            ]
        );

        // Card 2: Elite
        $elite = $this->seedCard(
            $tenant1,
            $templates['elite'],
            'aarav-mehta-elite',
            [
                'full_name' => 'Aarav Mehta',
                'designation' => 'Founder · Business Consultant',
                'company_name' => 'Mehta Growth Advisory',
                'tagline' => 'DIGITAL BUSINESS CARD',
                'bio' => 'Strategy, growth and execution support for ambitious businesses and founders.',
                'company_description' => 'A growth advisory firm that partners with founders and business leaders to build, scale and optimize their businesses.',
                'about_heading' => 'About My Company',
                'about_cta_label' => 'Learn More',
                'about_cta_url' => 'https://mehtaadvisory.example/about',
                'services_heading' => 'Advisory Focus',
                'work_heading' => 'Selected Work',
                'connect_heading' => 'Connect With Me',
                'consultation_label' => 'Book a Consultation',
                'consultation_url' => 'https://mehtaadvisory.example/book',
                'consultation_description' => 'Schedule a private 30-minute strategy review.',
                'services_tile_description' => 'Executive strategy and scaling advisory.',
                'google_review_url' => 'https://g.page/r/mehta-advisory-demo/review',
                'website_url' => 'https://mehtaadvisory.example',
                'location_label' => 'BKC, Mumbai',
                'address' => 'Suite 402, Trade Centre, BKC, Mumbai 400051',
                'google_maps_url' => 'https://maps.google.com/?q=Bandra+Kurla+Complex+Mumbai',
                'profile_photo_path' => '/assets/images/demo/portrait-elite.webp',
                'about_photo_path' => '/assets/images/demo/elite-boardroom.webp',
                'phone' => '+919820123456',
                'whatsapp' => '+919820123456',
                'email' => 'aarav@mehtaadvisory.example',
            ],
            [
                ['title' => 'Executive Strategy', 'description' => 'Board-level strategic reviews and quarterly OKR design.', 'image_path' => '/assets/images/demo/service-strategy.webp'],
                ['title' => 'Growth Architecture', 'description' => 'Designing predictable B2B acquisition engines.', 'image_path' => '/assets/images/demo/service-growth.webp'],
                ['title' => 'Operational Turnaround', 'description' => 'Streamlining margins and delivery speed.', 'image_path' => '/assets/images/demo/service-operations.webp'],
            ],
            [
                ['platform' => 'instagram', 'label' => 'Instagram', 'url' => 'https://instagram.com/mehtaadvisory'],
                ['platform' => 'linkedin', 'label' => 'LinkedIn', 'url' => 'https://linkedin.com/in/aaravmehta-demo'],
                ['platform' => 'website', 'label' => 'Website', 'url' => 'https://mehtaadvisory.example'],
            ]
        );

        // Card 3: Nova
        $nova = $this->seedCard(
            $tenant1,
            $templates['nova'],
            'aarav-mehta-nova',
            [
                'full_name' => 'Aarav Mehta',
                'designation' => 'Founder · business consultant',
                'company_name' => 'Mehta Growth Advisory',
                'tagline' => 'DIGITAL BUSINESS CARD',
                'bio' => 'I partner with business owners to solve challenges, find growth opportunities and build future-ready businesses.',
                'company_description' => 'Helping high-growth founders translate bold vision into repeatable revenue and calm operational execution.',
                'about_heading' => 'About My Firm',
                'about_cta_label' => 'Learn More',
                'about_cta_url' => 'https://mehtaadvisory.example/about',
                'services_heading' => 'My Services',
                'work_heading' => 'Work & Insights',
                'connect_heading' => 'Connect With Me',
                'consultation_label' => 'Book a Consultation',
                'consultation_url' => 'https://mehtaadvisory.example/book',
                'consultation_description' => "Let's discuss your business goals and next steps.",
                'services_tile_description' => 'Strategy, growth, operations and business advisory.',
                'google_review_url' => 'https://g.page/r/mehta-advisory-demo/review',
                'website_url' => 'https://mehtaadvisory.example',
                'location_label' => 'BKC, Mumbai',
                'address' => 'Suite 402, Trade Centre, BKC, Mumbai 400051',
                'google_maps_url' => 'https://maps.google.com/?q=Bandra+Kurla+Complex+Mumbai',
                'profile_photo_path' => '/assets/images/demo/portrait-nova.webp',
                'about_photo_path' => '/assets/images/demo/elite-boardroom.webp',
                'phone' => '+919820123456',
                'whatsapp' => '+919820123456',
                'email' => 'aarav@mehtaadvisory.example',
            ],
            [
                ['title' => 'Business Strategy', 'description' => 'Focused roadmaps backed by data and customer insights.', 'image_path' => '/assets/images/demo/service-strategy.webp'],
                ['title' => 'Growth & Scaling', 'description' => 'Repeatable acquisition and retention playbooks.', 'image_path' => '/assets/images/demo/service-growth.webp'],
                ['title' => 'Operations & Efficiency', 'description' => 'Lean processes and executive dashboards.', 'image_path' => '/assets/images/demo/service-operations.webp'],
            ],
            [
                ['platform' => 'instagram', 'label' => 'Instagram', 'url' => 'https://instagram.com/mehtaadvisory'],
                ['platform' => 'linkedin', 'label' => 'LinkedIn', 'url' => 'https://linkedin.com/in/aaravmehta-demo'],
                ['platform' => 'website', 'label' => 'Website', 'url' => 'https://mehtaadvisory.example'],
            ]
        );

        // 3. Client 2 — Kavya Dental Studio (Google Review stand ONLY, no visiting card!)
        $tenant2 = Tenant::updateOrCreate(
            ['slug' => 'velvet-dental-studio'],
            [
                'name' => 'Velvet Dental Studio',
                'contact_name' => 'Dr. Kavya Rao',
                'email' => 'kavya@taploop.local',
                'phone' => '+91 98450 77889',
                'website' => 'https://velvetdental.example',
                'industry' => 'Healthcare & Dental',
                'storage_limit_mb' => 20,
                'status' => 'ACTIVE',
                'notes' => 'Google Review NFC stand customer only — no digital visiting card required.',
            ]
        );
        $client2User = User::updateOrCreate(
            ['email' => 'kavya@taploop.local'],
            [
                'name' => 'Dr. Kavya Rao',
                'phone' => '+91 98450 77889',
                'role' => User::ROLE_CLIENT_ADMIN,
                'status' => 'ACTIVE',
                'password' => Hash::make('ClientDemo!2026'),
                'email_verified_at' => now(),
            ]
        );
        Membership::updateOrCreate(
            ['tenant_id' => $tenant2->id, 'user_id' => $client2User->id],
            ['role' => User::ROLE_CLIENT_ADMIN, 'is_primary' => true]
        );
        if (!$tenant2->subscriptions()->exists()) {
            $subService->createOrRenew($tenant2, $reviewPlan, [
                'starts_at' => now()->subDays(12),
                'ends_at' => now()->addDays(18), // expiring soon for dashboard widget!
                'payment_reference' => 'DEMO-UPI-44109',
            ], $admin->id);
        }

        // 4. Client 3 — Studio Kora Architecture (Instagram + Card)
        $tenant3 = Tenant::updateOrCreate(
            ['slug' => 'studio-kora'],
            [
                'name' => 'Studio Kora Interiors',
                'contact_name' => 'Rohan Kulkarni',
                'email' => 'rohan@taploop.local',
                'phone' => '+91 97650 33221',
                'website' => 'https://studiokora.example',
                'industry' => 'Interior Architecture',
                'storage_limit_mb' => 50,
                'status' => 'ACTIVE',
                'notes' => 'Instagram NFC card + Prestige digital visiting card.',
            ]
        );
        $client3User = User::updateOrCreate(
            ['email' => 'rohan@taploop.local'],
            [
                'name' => 'Rohan Kulkarni',
                'phone' => '+91 97650 33221',
                'role' => User::ROLE_CLIENT_ADMIN,
                'status' => 'ACTIVE',
                'password' => Hash::make('ClientDemo!2026'),
                'email_verified_at' => now(),
            ]
        );
        Membership::updateOrCreate(
            ['tenant_id' => $tenant3->id, 'user_id' => $client3User->id],
            ['role' => User::ROLE_CLIENT_ADMIN, 'is_primary' => true]
        );
        if (!$tenant3->subscriptions()->exists()) {
            $subService->createOrRenew($tenant3, $proPlan, [
                'starts_at' => now()->subMonths(2),
                'ends_at' => now()->addMonths(10),
                'payment_reference' => 'DEMO-UPI-99210',
            ], $admin->id);
        }

        $koraCard = $this->seedCard(
            $tenant3,
            $templates['prestige'],
            'rohan-kulkarni',
            [
                'full_name' => 'Rohan Kulkarni',
                'designation' => 'Principal Architect',
                'company_name' => 'Studio Kora Interiors',
                'tagline' => 'ARCHITECTURE & INTERIORS',
                'bio' => 'Crafting calm residential and boutique commercial spaces rooted in natural stone, timber, and daylight.',
                'company_description' => 'Pune-based interior architecture practice delivering turnkey residences and hospitality spaces.',
                'about_heading' => 'About Studio Kora',
                'about_cta_label' => 'View Portfolio',
                'about_cta_url' => 'https://studiokora.example',
                'services_heading' => 'Services',
                'work_heading' => 'Recent Spaces',
                'connect_heading' => 'Connect',
                'consultation_label' => 'Book Studio Visit',
                'consultation_url' => 'https://studiokora.example/visit',
                'google_review_url' => 'https://g.page/r/studio-kora-demo/review',
                'website_url' => 'https://studiokora.example',
                'location_label' => 'Koregaon Park, Pune',
                'address' => 'Lane 6, Koregaon Park, Pune 411001',
                'google_maps_url' => 'https://maps.google.com/?q=Koregaon+Park+Pune',
                'profile_photo_path' => '/assets/images/demo/portrait-prestige.webp',
                'about_photo_path' => '/assets/images/demo/elite-boardroom.webp',
                'phone' => '+919765033221',
                'whatsapp' => '+919765033221',
                'email' => 'rohan@studiokora.example',
            ],
            [
                ['title' => 'Residential Design', 'description' => 'Bespoke homes and penthouses tailored to light and material warmth.', 'image_path' => '/assets/images/demo/service-operations.webp'],
                ['title' => 'Boutique Offices', 'description' => 'Quiet, tactile workspaces for modern teams.', 'image_path' => '/assets/images/demo/elite-boardroom.webp'],
                ['title' => 'Turnkey Execution', 'description' => 'End-to-end site coordination and millwork curation.', 'image_path' => '/assets/images/demo/service-growth.webp'],
            ],
            [
                ['platform' => 'instagram', 'label' => 'Instagram', 'url' => 'https://instagram.com/studiokora.example'],
                ['platform' => 'linkedin', 'label' => 'LinkedIn', 'url' => 'https://linkedin.com/company/studiokora-demo'],
                ['platform' => 'website', 'label' => 'Website', 'url' => 'https://studiokora.example'],
            ]
        );

        // 5. Smart Links
        $slCard = SmartLink::updateOrCreate(
            ['code' => 'AX82K5Q'],
            [
                'tenant_id' => $tenant1->id,
                'label' => 'Aarav Metal NFC Card',
                'destination_type' => 'DIGITAL_CARD',
                'digital_card_id' => $prestige->id,
                'source_channel' => 'NFC',
                'is_active' => true,
                'click_count_total' => 148,
                'notes' => 'Primary card programmed into executive matte black card.',
            ]
        );

        $slReview = SmartLink::updateOrCreate(
            ['code' => 'GR74M9P'],
            [
                'tenant_id' => $tenant2->id,
                'label' => 'Velvet Dental Reception Google Review Stand',
                'destination_type' => 'GOOGLE_REVIEW',
                'destination_value' => 'https://search.google.com/local/writereview?placeid=DEMO_PLACE_ID',
                'source_channel' => 'NFC',
                'is_active' => true,
                'click_count_total' => 231,
                'notes' => 'Front-desk acrylic stand.',
            ]
        );

        $slInsta = SmartLink::updateOrCreate(
            ['code' => 'IG39N2V'],
            [
                'tenant_id' => $tenant3->id,
                'label' => 'Studio Kora Instagram NFC Card',
                'destination_type' => 'INSTAGRAM',
                'destination_value' => 'https://instagram.com/studiokora.example',
                'source_channel' => 'NFC',
                'is_active' => true,
                'click_count_total' => 94,
            ]
        );

        $slQrCard = SmartLink::updateOrCreate(
            ['code' => 'QR55T8W'],
            [
                'tenant_id' => $tenant1->id,
                'label' => 'Aarav Brochure QR Code',
                'destination_type' => 'DIGITAL_CARD',
                'digital_card_id' => $nova->id,
                'source_channel' => 'QR',
                'is_active' => true,
                'click_count_total' => 62,
                'notes' => 'Separate code for printed brochure tracking.',
            ]
        );

        // 6. NFC Devices
        NfcDevice::updateOrCreate(
            ['device_code' => 'TL-NFC-0001'],
            [
                'public_code' => 'DVC001',
                'tenant_id' => $tenant1->id,
                'smart_link_id' => $slCard->id,
                'product_type' => 'DIGITAL_CARD',
                'label' => 'Aarav Matte Black Metal Card',
                'status' => 'ACTIVE',
                'activated_at' => now()->subDays(40),
            ]
        );
        NfcDevice::updateOrCreate(
            ['device_code' => 'TL-GRV-0002'],
            [
                'public_code' => 'GRV002',
                'tenant_id' => $tenant2->id,
                'smart_link_id' => $slReview->id,
                'product_type' => 'GOOGLE_REVIEW_STAND',
                'label' => 'Reception Desk Stand #1',
                'status' => 'ACTIVE',
                'activated_at' => now()->subDays(12),
            ]
        );
        NfcDevice::updateOrCreate(
            ['device_code' => 'TL-INS-0003'],
            [
                'public_code' => 'INS003',
                'tenant_id' => $tenant3->id,
                'smart_link_id' => $slInsta->id,
                'product_type' => 'INSTAGRAM_CARD',
                'label' => 'Studio Kora Desk Card',
                'status' => 'ACTIVE',
                'activated_at' => now()->subDays(28),
            ]
        );
        NfcDevice::updateOrCreate(
            ['device_code' => 'TL-NFC-0004'],
            [
                'public_code' => 'INV004',
                'tenant_id' => null,
                'smart_link_id' => null,
                'product_type' => 'GOOGLE_REVIEW_CARD',
                'label' => 'Unassigned Stock Batch A',
                'status' => 'UNASSIGNED',
            ]
        );

        // 7. Sample Enquiries
        if (!Enquiry::exists()) {
            Enquiry::create([
                'tenant_id' => $tenant1->id,
                'digital_card_id' => $prestige->id,
                'name' => 'Priya Nair',
                'email' => 'priya@nairfoods.example',
                'phone' => '+91 98204 55110',
                'message' => 'Looking for a quarterly growth strategy workshop for our 14-person leadership team.',
                'status' => 'NEW',
            ]);
            Enquiry::create([
                'tenant_id' => $tenant3->id,
                'digital_card_id' => $koraCard->id,
                'name' => 'Vikram Joshi',
                'email' => 'vikram@joshi.example',
                'phone' => '+91 98220 99812',
                'message' => 'Interested in turnkey interiors for a 2,400 sq ft residence in Baner.',
                'status' => 'CONTACTED',
            ]);
        }

        // 8. Sample 14-day Daily Analytics (clearly marked sample data)
        if (!DailyAnalytics::exists()) {
            $rng = [14, 18, 22, 19, 25, 31, 27, 29, 36, 33, 41, 38, 44, 28];
            for ($i = 13; $i >= 0; $i--) {
                $date = now()->subDays($i)->toDateString();
                $base = $rng[13 - $i];

                DailyAnalytics::create(['tenant_id' => $tenant1->id, 'date' => $date, 'entity_type' => 'card', 'entity_id' => $prestige->id, 'event_type' => 'view', 'count' => $base]);
                DailyAnalytics::create(['tenant_id' => $tenant1->id, 'date' => $date, 'entity_type' => 'card', 'entity_id' => $prestige->id, 'event_type' => 'save_contact', 'count' => max(2, intdiv($base, 4))]);
                DailyAnalytics::create(['tenant_id' => $tenant1->id, 'date' => $date, 'entity_type' => 'card', 'entity_id' => $prestige->id, 'event_type' => 'whatsapp', 'count' => max(1, intdiv($base, 5))]);
                DailyAnalytics::create(['tenant_id' => $tenant1->id, 'date' => $date, 'entity_type' => 'smart_link', 'entity_id' => $slCard->id, 'event_type' => 'tap', 'count' => max(3, intdiv($base, 2))]);

                DailyAnalytics::create(['tenant_id' => $tenant1->id, 'date' => $date, 'entity_type' => 'card', 'entity_id' => $elite->id, 'event_type' => 'view', 'count' => max(4, intdiv($base, 3))]);
                DailyAnalytics::create(['tenant_id' => $tenant1->id, 'date' => $date, 'entity_type' => 'card', 'entity_id' => $nova->id, 'event_type' => 'view', 'count' => max(5, intdiv($base, 2))]);

                DailyAnalytics::create(['tenant_id' => $tenant2->id, 'date' => $date, 'entity_type' => 'smart_link', 'entity_id' => $slReview->id, 'event_type' => 'google_review', 'count' => max(4, intdiv($base, 2) + 3)]);
                DailyAnalytics::create(['tenant_id' => $tenant3->id, 'date' => $date, 'entity_type' => 'smart_link', 'entity_id' => $slInsta->id, 'event_type' => 'instagram', 'count' => max(2, intdiv($base, 4) + 1)]);
                DailyAnalytics::create(['tenant_id' => $tenant3->id, 'date' => $date, 'entity_type' => 'card', 'entity_id' => $koraCard->id, 'event_type' => 'view', 'count' => max(5, intdiv($base, 2))]);
            }

            AuditLog::record('demo.seeded', null, null, ['note' => 'Initial local demo dataset seeded'], $admin->id);
        }
    }

    private function seedCard(Tenant $tenant, Template $template, string $slug, array $attrs, array $services, array $socials): DigitalCard
    {
        $phone = $attrs['phone'] ?? null;
        $whatsapp = $attrs['whatsapp'] ?? null;
        $email = $attrs['email'] ?? null;
        unset($attrs['phone'], $attrs['whatsapp'], $attrs['email']);

        $card = DigitalCard::updateOrCreate(
            ['slug' => $slug],
            array_merge($attrs, [
                'tenant_id' => $tenant->id,
                'template_id' => $template->id,
                'status' => 'PUBLISHED',
                'published_at' => now()->subDays(15),
                'current_revision' => 1,
                'view_count_total' => 380,
            ])
        );

        if (!$card->contacts()->exists()) {
            if ($phone) {
                CardContact::create(['digital_card_id' => $card->id, 'tenant_id' => $tenant->id, 'type' => 'PHONE', 'label' => 'Call', 'value' => $phone, 'is_primary' => true, 'sort_order' => 1, 'is_active' => true]);
            }
            if ($whatsapp) {
                CardContact::create(['digital_card_id' => $card->id, 'tenant_id' => $tenant->id, 'type' => 'WHATSAPP', 'label' => 'WhatsApp', 'value' => $whatsapp, 'is_primary' => true, 'sort_order' => 2, 'is_active' => true]);
            }
            if ($email) {
                CardContact::create(['digital_card_id' => $card->id, 'tenant_id' => $tenant->id, 'type' => 'EMAIL', 'label' => 'Email', 'value' => $email, 'is_primary' => true, 'sort_order' => 3, 'is_active' => true]);
            }
        }

        if (!$card->services()->exists()) {
            foreach ($services as $idx => $sv) {
                CardService::create([
                    'digital_card_id' => $card->id,
                    'tenant_id' => $tenant->id,
                    'title' => $sv['title'],
                    'description' => $sv['description'],
                    'image_path' => $sv['image_path'],
                    'sort_order' => $idx + 1,
                    'is_active' => true,
                ]);
            }
        }

        if (!$card->socialLinks()->exists()) {
            foreach ($socials as $idx => $s) {
                CardSocialLink::create([
                    'digital_card_id' => $card->id,
                    'tenant_id' => $tenant->id,
                    'platform' => $s['platform'],
                    'label' => $s['label'],
                    'url' => $s['url'],
                    'sort_order' => $idx + 1,
                    'is_active' => true,
                ]);
            }
        }

        if (!$card->galleryMedia()->exists()) {
            $gallery = [
                ['path' => '/assets/images/demo/nova-insights.webp', 'alt_text' => 'Quarterly growth dashboard review'],
                ['path' => '/assets/images/demo/elite-boardroom.webp', 'alt_text' => 'Executive boardroom session'],
                ['path' => '/assets/images/demo/nova-notebook.webp', 'alt_text' => 'Strategy notes and planning'],
            ];
            foreach ($gallery as $idx => $g) {
                CardMedia::create([
                    'digital_card_id' => $card->id,
                    'tenant_id' => $tenant->id,
                    'collection' => 'gallery',
                    'path' => $g['path'],
                    'thumb_path' => $g['path'],
                    'alt_text' => $g['alt_text'],
                    'width' => 640,
                    'height' => 480,
                    'mime_type' => 'image/webp',
                    'file_size' => 30000,
                    'sort_order' => $idx + 1,
                ]);
            }
        }

        if (!$card->sections()->exists()) {
            $sections = [
                ['hero', 'Hero Profile', 1],
                ['actions', 'Quick Actions', 2],
                ['feature_tiles', 'Feature Tiles', 3],
                ['services', 'Services', 4],
                ['about', 'About Company', 5],
                ['gallery', 'Work & Insights Gallery', 6],
                ['enquiry', 'Send Enquiry', 7],
                ['socials', 'Social Footer', 8],
            ];
            foreach ($sections as [$key, $label, $order]) {
                CardSection::create([
                    'digital_card_id' => $card->id,
                    'tenant_id' => $tenant->id,
                    'section_key' => $key,
                    'label' => $label,
                    'is_enabled' => true,
                    'sort_order' => $order,
                ]);
            }
        }

        return $card;
    }
}
