<?php

namespace Tests\Feature;

use App\Models\DigitalCard;
use App\Models\Membership;
use App\Models\NfcDevice;
use App\Models\Plan;
use App\Models\SmartLink;
use App\Models\Subscription;
use App\Models\Template;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\CoreCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TapLoopPlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreCatalogSeeder::class);
    }

    private function makeAdmin(): User
    {
        return User::create([
            'name' => 'Admin',
            'email' => 'admin@test.local',
            'role' => User::ROLE_SUPER_ADMIN,
            'status' => 'ACTIVE',
            'password' => Hash::make('secret1234'),
        ]);
    }

    private function makeClient(string $slug, string $email, bool $withSub = true, bool $expired = false): array
    {
        $tenant = Tenant::create([
            'name' => ucfirst($slug) . ' Corp',
            'slug' => $slug,
            'contact_name' => 'Owner ' . $slug,
            'email' => $email,
            'phone' => '+919800000001',
            'storage_limit_mb' => 50,
            'status' => 'ACTIVE',
        ]);
        $user = User::create([
            'name' => 'Owner ' . $slug,
            'email' => $email,
            'role' => User::ROLE_CLIENT_ADMIN,
            'status' => 'ACTIVE',
            'password' => Hash::make('client1234'),
        ]);
        Membership::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'role' => User::ROLE_CLIENT_ADMIN,
            'is_primary' => true,
        ]);
        if ($withSub) {
            $plan = Plan::where('slug', 'professional-card')->firstOrFail();
            Subscription::create([
                'tenant_id' => $tenant->id,
                'plan_id' => $plan->id,
                'status' => $expired ? 'EXPIRED' : 'ACTIVE',
                'starts_at' => now()->subMonths(2),
                'ends_at' => $expired ? now()->subDays(10) : now()->addMonths(10),
                'grace_ends_at' => $expired ? now()->subDays(3) : now()->addMonths(10)->addDays(7),
                'amount_paid_cents' => $plan->price_cents,
                'currency' => 'INR',
            ]);
        }
        return [$tenant, $user];
    }

    private function makeCard(Tenant $tenant, string $templateKey = 'prestige', string $slug = 'sample-card', string $status = 'PUBLISHED'): DigitalCard
    {
        $tpl = Template::where('key', $templateKey)->firstOrFail();
        $card = DigitalCard::create([
            'tenant_id' => $tenant->id,
            'template_id' => $tpl->id,
            'slug' => $slug,
            'status' => $status,
            'full_name' => 'Aarav Mehta',
            'designation' => 'Founder',
            'company_name' => 'Mehta Advisory',
            'bio' => 'Strategy consultant.',
            'website_url' => 'https://mehta.example',
            'published_at' => $status === 'PUBLISHED' ? now() : null,
        ]);
        $card->contacts()->create(['tenant_id' => $tenant->id, 'type' => 'PHONE', 'label' => 'Call', 'value' => '+919820123456', 'is_primary' => true]);
        $card->contacts()->create(['tenant_id' => $tenant->id, 'type' => 'EMAIL', 'label' => 'Email', 'value' => 'aarav@mehta.example', 'is_primary' => true]);
        $card->contacts()->create(['tenant_id' => $tenant->id, 'type' => 'WHATSAPP', 'label' => 'WhatsApp', 'value' => '+919820123456', 'is_primary' => true]);
        return $card;
    }

    public function test_super_admin_and_client_login(): void
    {
        $admin = $this->makeAdmin();
        $this->post('/login', ['email' => $admin->email, 'password' => 'secret1234'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get('/admin')->assertOk()->assertSee('Admin Dashboard');
        $this->post('/logout');

        // Client login must remain disabled (Super Admin portal only)
        [, $clientUser] = $this->makeClient('alpha', 'alpha@test.local');
        $this->post('/login', ['email' => $clientUser->email, 'password' => 'client1234'])
            ->assertRedirect()
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Direct actingAs authorization still isolates tenants cleanly
        $this->actingAs($clientUser)->get('/admin')->assertForbidden();
    }

    public function test_admin_can_onboard_stand_only_client_without_card(): void
    {
        $admin = $this->makeAdmin();
        $plan = Plan::where('slug', 'review-stand')->firstOrFail();

        $res = $this->actingAs($admin)->post(route('admin.clients.onboard.store'), [
            'business_name' => 'Sunny Cafe',
            'contact_name' => 'Ravi Shah',
            'email' => 'ravi@sunnycafe.example',
            'phone' => '+919811122233',
            'login_password' => 'CafePass!123',
            'plan_id' => $plan->id,
            'products' => ['GOOGLE_REVIEW_STAND'],
            'google_review_url' => 'https://search.google.com/local/writereview?placeid=TEST123',
            'create_card' => '0',
            'smart_link_type' => 'GOOGLE_REVIEW',
            'smart_link_channel' => 'NFC',
            'starts_at' => now()->toDateString(),
            'publish_immediately' => '1',
        ]);

        $res->assertRedirect();
        $tenant = Tenant::where('name', 'Sunny Cafe')->firstOrFail();
        $this->assertEquals(0, $tenant->digitalCards()->count());
        $this->assertEquals(1, $tenant->smartLinks()->count());
    }

    public function test_tenant_isolation_blocks_cross_tenant_access(): void
    {
        [$tenantA, $userA] = $this->makeClient('alpha', 'alpha@test.local');
        [$tenantB, $userB] = $this->makeClient('beta', 'beta@test.local');

        $cardB = $this->makeCard($tenantB, 'prestige', 'beta-card');
        $linkB = SmartLink::create([
            'tenant_id' => $tenantB->id,
            'code' => 'BETALINK',
            'label' => 'Beta Link',
            'destination_type' => 'WEBSITE',
            'destination_value' => 'https://beta.example',
            'source_channel' => 'NFC',
            'is_active' => true,
        ]);

        $this->actingAs($userA)->get(route('client.cards.edit', $cardB))->assertForbidden();
        $this->actingAs($userA)->put(route('client.cards.update', $cardB), [
            'template_id' => $cardB->template_id,
            'slug' => 'hijacked',
            'full_name' => 'Hacker',
        ])->assertForbidden();
        $this->actingAs($userA)->put(route('client.smart-links.update', $linkB), [
            'label' => 'Hijack',
            'destination_type' => 'WEBSITE',
            'destination_value' => 'https://evil.example',
        ])->assertForbidden();
    }

    public function test_all_three_templates_render_and_switching_preserves_content(): void
    {
        [$tenant, $user] = $this->makeClient('showcase', 'show@test.local');
        foreach (['prestige', 'elite', 'nova'] as $tpl) {
            $card = $this->makeCard($tenant, $tpl, "aarav-{$tpl}");
            $this->get("/c/aarav-{$tpl}")->assertOk()->assertSee('Aarav')->assertSee('Save Contact');
        }

        $card = DigitalCard::where('slug', 'aarav-prestige')->firstOrFail();
        $card->services()->create(['tenant_id' => $tenant->id, 'title' => 'Growth Strategy', 'sort_order' => 1]);
        $novaTpl = Template::where('key', 'nova')->firstOrFail();

        $this->actingAs($user)->post(route('client.cards.template', $card), [
            'template_id' => $novaTpl->id,
            'reset_colors' => 1,
        ])->assertRedirect();

        $card->refresh();
        $this->assertEquals('nova', $card->template->key);
        $this->assertEquals('Aarav Mehta', $card->full_name);
        $this->assertEquals(1, $card->services()->count());
        $this->assertEquals(3, $card->contacts()->count());
    }

    public function test_draft_saving_keeps_published_card_unchanged(): void
    {
        [$tenant, $user] = $this->makeClient('draftco', 'draft@test.local');
        $card = $this->makeCard($tenant, 'prestige', 'live-owner', 'PUBLISHED');

        $this->actingAs($user)->put(route('client.cards.update', $card), [
            'template_id' => $card->template_id,
            'slug' => 'live-owner',
            'full_name' => 'Draft Name Change',
            'action' => 'save_draft',
        ])->assertRedirect();

        // Public card must still show original published name!
        $this->get('/c/live-owner')->assertOk()->assertSee('Aarav')->assertDontSee('Draft Name Change');

        // After publish, new name goes live and cache is invalidated
        $this->actingAs($user)->post(route('client.cards.publish', $card))->assertRedirect();
        $this->get('/c/live-owner')->assertOk()->assertSee('Draft')->assertSee('Name Change');
    }

    public function test_vcard_generation_and_injection_escaping(): void
    {
        [$tenant] = $this->makeClient('vcardco', 'vcard@test.local');
        $card = $this->makeCard($tenant, 'prestige', 'esc-card');
        $card->update(['company_name' => "Acme; Co, Ltd\r\nFAKE:HEADER"]);

        $res = $this->get('/c/esc-card/vcard');
        $res->assertOk();
        $this->assertStringContainsString('text/vcard', $res->headers->get('Content-Type'));
        $body = $res->getContent();
        $this->assertStringContainsString('BEGIN:VCARD', $body);
        $this->assertStringContainsString('ORG:Acme\; Co\, Ltd FAKE:HEADER', $body);
        $this->assertStringNotContainsString("\r\nFAKE:HEADER", $body);
    }

    public function test_qr_code_svg_and_png_generation(): void
    {
        [$tenant] = $this->makeClient('qrco', 'qr@test.local');
        $this->makeCard($tenant, 'nova', 'qr-card');

        $svg = $this->get('/c/qr-card/qr?format=svg');
        $svg->assertOk();
        $this->assertStringContainsString('image/svg+xml', $svg->headers->get('Content-Type'));
        $this->assertStringContainsString('<svg', $svg->getContent());

        $png = $this->get('/c/qr-card/qr?format=png');
        $png->assertOk();
        $this->assertStringContainsString('image/png', $png->headers->get('Content-Type'));
    }

    public function test_smart_link_redirect_disabled_expired_and_malicious_urls(): void
    {
        [$tenant, $user] = $this->makeClient('smartco', 'smart@test.local');
        $link = SmartLink::create([
            'tenant_id' => $tenant->id,
            'code' => 'AX82TEST',
            'label' => 'Review Stand',
            'destination_type' => 'GOOGLE_REVIEW',
            'destination_value' => 'https://search.google.com/local/writereview?placeid=ABC',
            'source_channel' => 'NFC',
            'is_active' => true,
        ]);

        // Valid temporary 302 redirect (never permanent 301!)
        $res = $this->get('/t/AX82TEST');
        $res->assertStatus(302);
        $res->assertRedirect('https://search.google.com/local/writereview?placeid=ABC');
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $this->assertDatabaseHas('daily_analytics', [
            'tenant_id' => $tenant->id,
            'entity_type' => 'smart_link',
            'entity_id' => $link->id,
            'event_type' => 'google_review',
        ]);

        // Disabled link returns 403
        $link->update(['is_active' => false]);
        $this->get('/t/AX82TEST')->assertStatus(403);

        // Reject javascript: malicious redirect URL
        $this->actingAs($user)->put(route('client.smart-links.update', $link), [
            'label' => 'Evil',
            'destination_type' => 'CUSTOM_URL',
            'destination_value' => 'javascript:alert(1)',
            'is_active' => 1,
        ])->assertSessionHasErrors('destination_value');

        // Expired subscription blocks card & smart link
        [$expTenant] = $this->makeClient('expiredco', 'exp@test.local', true, true);
        $this->makeCard($expTenant, 'elite', 'exp-card');
        $this->get('/c/exp-card')->assertStatus(403)->assertSee('Subscription Inactive');
    }

    public function test_nfc_assignment_prevents_cross_tenant_link_mismatch(): void
    {
        $admin = $this->makeAdmin();
        [$tenantA] = $this->makeClient('na', 'na@test.local');
        [$tenantB] = $this->makeClient('nb', 'nb@test.local');
        $linkB = SmartLink::create([
            'tenant_id' => $tenantB->id,
            'code' => 'BLINK999',
            'label' => 'B Link',
            'destination_type' => 'WEBSITE',
            'destination_value' => 'https://b.example',
            'source_channel' => 'NFC',
            'is_active' => true,
        ]);
        $device = NfcDevice::create([
            'device_code' => 'TL-TEST-01',
            'public_code' => 'PUB001',
            'product_type' => 'DIGITAL_CARD',
            'status' => 'UNASSIGNED',
        ]);

        $this->actingAs($admin)->put(route('admin.nfc.update', $device), [
            'tenant_id' => $tenantA->id,
            'smart_link_id' => $linkB->id,
            'status' => 'ACTIVE',
        ])->assertSessionHasErrors('smart_link_id');
    }

    public function test_image_upload_validation_and_enquiry_submission(): void
    {
        Storage::fake('public');
        [$tenant, $user] = $this->makeClient('mediaco', 'media@test.local');
        $card = $this->makeCard($tenant, 'prestige', 'media-card');

        // Reject SVG upload
        $svg = UploadedFile::fake()->create('evil.svg', 5, 'image/svg+xml');
        $this->actingAs($user)->post(route('client.cards.media.upload', $card), [
            'collection' => 'profile',
            'image' => $svg,
        ])->assertSessionHasErrors('image');

        // Accept valid PNG and optimize to WebP
        $png = UploadedFile::fake()->image('portrait.png', 400, 500);
        $this->actingAs($user)->post(route('client.cards.media.upload', $card), [
            'collection' => 'profile',
            'image' => $png,
        ])->assertRedirect();

        $card->refresh();
        $this->assertStringEndsWith('.webp', (string) $card->profile_photo_path);

        // Public enquiry dispatches directly to WhatsApp/Email without storing personal data in DB
        $enqRes = $this->postJson('/c/media-card/enquiry', [
            'name' => 'Priya Nair',
            'email' => 'priya@example.com',
            'phone' => '+919820455110',
            'channel' => 'whatsapp',
            'message' => 'Interested in a growth strategy workshop.',
        ]);
        $enqRes->assertOk()->assertJson(['ok' => true, 'channel' => 'whatsapp']);
        $this->assertStringStartsWith('https://wa.me/', $enqRes->json('redirect_url'));
        $this->assertDatabaseMissing('enquiries', ['name' => 'Priya Nair']);
        $this->assertDatabaseHas('daily_analytics', [
            'tenant_id' => $tenant->id,
            'entity_type' => 'card',
            'entity_id' => $card->id,
            'event_type' => 'enquiry',
        ]);
    }

    public function test_public_card_cache_hit_works_with_file_store_serialization(): void
    {
        config(['cache.default' => 'file']);
        \Illuminate\Support\Facades\Cache::store('file')->clear();

        [$tenant] = $this->makeClient('cacheco', 'cache@test.local');
        $this->makeCard($tenant, 'prestige', 'cached-card');

        // First call populates file cache; second call reads & hydrates from serialized plain arrays
        $this->get('/c/cached-card')->assertOk()->assertSee('Aarav');
        $this->get('/c/cached-card')->assertOk()->assertSee('Aarav');
        $this->get('/c/cached-card/vcard')->assertOk()->assertSee('BEGIN:VCARD');
    }

    public function test_full_admin_end_to_end_onboard_upload_replace_switch_publish_flow(): void
    {
        Storage::fake('public');
        $admin = $this->makeAdmin();
        $prestige = Template::where('key', 'prestige')->firstOrFail();
        $nova = Template::where('key', 'nova')->firstOrFail();

        // 1-7. Quick 3-step onboarding with real profile photo & company logo
        $profile1 = UploadedFile::fake()->image('profile1.jpg', 500, 650);
        $logo = UploadedFile::fake()->image('logo.png', 240, 240);

        $res = $this->actingAs($admin)->post(route('admin.clients.onboard.store'), [
            'contact_name' => 'Riya Kulkarni',
            'business_name' => 'Kulkarni Design Lab',
            'phone' => '+919822334455',
            'email' => 'riya@kulkarnilab.example',
            'create_card' => '1',
            'template_id' => $prestige->id,
            'card_designation' => 'Creative Director',
            'bio' => 'Brand identity and packaging design.',
            'website' => 'https://kulkarnilab.example',
            'google_review_url' => 'https://search.google.com/local/writereview?placeid=RIYA',
            'profile_photo' => $profile1,
            'company_logo' => $logo,
            'publish_immediately' => '1',
        ]);
        $res->assertRedirect();

        $tenant = Tenant::where('email', 'riya@kulkarnilab.example')->firstOrFail();
        $card = $tenant->digitalCards()->firstOrFail();
        $this->assertEquals('PUBLISHED', $card->status);
        $this->assertNotNull($card->profile_photo_path);
        $this->assertNotNull($card->company_logo_path);
        $this->assertStringEndsWith('.webp', $card->profile_photo_path);
        $this->assertStringEndsWith('.webp', $card->company_logo_path);
        $oldProfileRel = substr($card->profile_photo_path, strlen('/storage/'));
        Storage::disk('public')->assertExists($oldProfileRel);

        // 8-9. Public card shows uploaded profile & logo
        $this->get("/c/{$card->slug}")
            ->assertOk()
            ->assertSee($card->profile_photo_path, false)
            ->assertSee($card->company_logo_path, false);

        // 10. Clients page exposes direct Edit Client, Edit Card, View Live Card, Copy Link, Download QR
        $this->actingAs($admin)->get(route('admin.clients.index'))
            ->assertOk()
            ->assertSee('Edit Client')
            ->assertSee('Edit Card')
            ->assertSee('View Live Card')
            ->assertSee('Copy Card Link')
            ->assertSee('Download QR');

        // 11. Admin opens Edit Card directly without switching accounts
        $this->actingAs($admin)->get(route('client.cards.edit', $card))
            ->assertOk()
            ->assertSee('Admin Editing Mode');

        // 12. Replace profile photo via JSON upload; old file deleted safely!
        $profile2 = UploadedFile::fake()->image('profile2.png', 520, 680);
        $up = $this->actingAs($admin)->postJson(route('client.cards.media.upload', $card), [
            'collection' => 'profile',
            'image' => $profile2,
        ]);
        $up->assertOk()->assertJson(['ok' => true]);
        $card->refresh();
        $newProfilePath = $card->profile_photo_path;
        $this->assertNotEquals('/storage/' . $oldProfileRel, $newProfilePath);
        Storage::disk('public')->assertMissing($oldProfileRel);
        Storage::disk('public')->assertExists(substr($newProfilePath, strlen('/storage/')));

        // Upload cover, about, and gallery images too
        foreach (['cover', 'about', 'gallery'] as $col) {
            $img = UploadedFile::fake()->image("{$col}.jpg", 640, 480);
            $this->actingAs($admin)->postJson(route('client.cards.media.upload', $card), [
                'collection' => $col,
                'image' => $img,
            ])->assertOk()->assertJson(['ok' => true]);
        }

        // Remove cover slot cleanly
        $this->actingAs($admin)->deleteJson(route('client.cards.media.remove-slot', $card), [
            'collection' => 'cover',
        ])->assertOk()->assertJson(['ok' => true]);
        $card->refresh();
        $this->assertNull($card->cover_photo_path);

        // 13-15. Update name, phone, switch template to Nova, save & publish
        $this->actingAs($admin)->put(route('client.cards.update', $card), [
            'template_id' => $nova->id,
            'slug' => $card->slug,
            'full_name' => 'Riya Deshmukh',
            'designation' => 'Principal Designer',
            'company_name' => 'Kulkarni Design Lab',
            'phone' => '+919900112233',
            'whatsapp' => '+919900112233',
            'email' => 'riya@kulkarnilab.example',
            'profile_photo_position' => 'center 12%',
            'action' => 'publish',
        ])->assertRedirect();

        // 16-17. Public card reflects new name, phone, new profile photo, logo & Nova template!
        $this->get("/c/{$card->slug}")
            ->assertOk()
            ->assertSee('tpl-nova', false)
            ->assertSee('Riya')
            ->assertSee('Deshmukh')
            ->assertSee('+919900112233', false)
            ->assertSee($newProfilePath, false)
            ->assertSee($card->company_logo_path, false);

        // Admin can also edit client details & create card for card-less client
        $this->actingAs($admin)->put(route('admin.clients.update', $tenant), [
            'name' => 'Kulkarni Lab Updated',
            'contact_name' => 'Riya Deshmukh',
            'email' => 'riya@kulkarnilab.example',
            'phone' => '+919900112233',
            'storage_limit_mb' => 75,
            'status' => 'ACTIVE',
        ])->assertRedirect(route('admin.clients.index'));

        [$standOnly] = $this->makeClient('standonly', 'stand@test.local');
        $this->actingAs($admin)->post(route('admin.clients.create-card', $standOnly))
            ->assertRedirect();
        $this->assertEquals(1, $standOnly->digitalCards()->count());

        // 19. Client isolation still enforced!
        [, $otherUser] = $this->makeClient('unrelated', 'other@test.local');
        $this->actingAs($otherUser)->postJson(route('client.cards.media.upload', $card), [
            'collection' => 'profile',
            'image' => UploadedFile::fake()->image('hack.png', 200, 200),
        ])->assertForbidden();
        $this->actingAs($otherUser)->get(route('client.cards.edit', $card))->assertForbidden();
    }

    public function test_hotel_billing_product_no_work_insights_and_whatsapp_email_enquiry_all_templates(): void
    {
        Storage::fake('public');
        [$tenant, $clientUser] = $this->makeClient('hotelco', 'hotel@test.local');
        [$otherTenant, $otherUser] = $this->makeClient('otherco', 'otheraudit@test.local');
        $card = $this->makeCard($tenant, 'prestige', 'hotel-card');

        // Reject mismatched platform URL (GitHub URL inside Instagram field!)
        $this->actingAs($clientUser)->put(route('client.cards.update', $card), [
            'template_id' => $card->template_id,
            'slug' => 'hotel-card',
            'full_name' => 'Vikram Rao',
            'socials_present' => 1,
            'socials' => [
                ['platform' => 'instagram', 'label' => 'Instagram', 'url' => 'https://github.com/wrongplace'],
            ],
        ])->assertSessionHasErrors('socials.0.url');

        // Upload real Hotel Billing System product screenshot image (auto-optimized to WebP)
        $prodImgPath = $this->actingAs($clientUser)->postJson(route('client.cards.media.upload', $card), [
            'collection' => 'product',
            'image' => UploadedFile::fake()->image('hotel-billing-pos.png', 1200, 750),
        ])->assertOk()->assertJson(['ok' => true])->json('path');
        $this->assertStringEndsWith('.webp', (string) $prodImgPath);

        // Save Hotel Billing System product with contain fit + price + GitHub + Instagram + Website + Google Review
        $this->actingAs($clientUser)->put(route('client.cards.update', $card), [
            'template_id' => $card->template_id,
            'slug' => 'hotel-card',
            'full_name' => 'Vikram Rao',
            'designation' => 'Hospitality Software Founder',
            'company_name' => 'Rao Tech Systems',
            'phone' => '+919822001122',
            'whatsapp' => '+919822001122',
            'email' => 'sales@raotech.test',
            'website_url' => 'https://raotech.test',
            'google_review_url' => 'https://g.page/r/raotech/review',
            'services_present' => 1,
            'services' => [
                [
                    'item_type' => 'product',
                    'title' => 'Hotel Billing System',
                    'description' => 'Fast GST billing, KOT, room folio, and daily sales reports for hotels and restaurants.',
                    'price' => '₹14,999',
                    'image_path' => $prodImgPath,
                    'image_fit' => 'contain',
                    'image_position' => 'center center',
                    'url' => 'https://raotech.test/hotel-billing',
                    'sort_order' => 1,
                    'is_active' => 1,
                ],
                [
                    'item_type' => 'service',
                    'title' => 'Hidden Draft Item',
                    'description' => 'Should stay hidden',
                    'sort_order' => 2,
                    'is_active' => 0,
                ],
            ],
            'socials_present' => 1,
            'socials' => [
                ['platform' => 'instagram', 'label' => 'Instagram', 'url' => 'https://instagram.com/raotech', 'sort_order' => 1, 'is_active' => 1],
                ['platform' => 'linkedin', 'label' => 'LinkedIn', 'url' => 'https://linkedin.com/company/raotech', 'sort_order' => 2, 'is_active' => 1],
                ['platform' => 'website', 'label' => 'Website', 'url' => 'https://raotech.test', 'sort_order' => 3, 'is_active' => 1],
                ['platform' => 'github', 'label' => 'GitHub', 'url' => 'https://github.com/raotech', 'sort_order' => 4, 'is_active' => 1],
            ],
            'action' => 'save_draft',
        ])->assertRedirect();

        // Editor must NOT include removed Gallery section, while Services upload dropzone IS present
        $this->actingAs($clientUser)->get(route('client.cards.edit', $card))
            ->assertOk()
            ->assertSee('Upload Image')
            ->assertSee('Drag &amp; drop image here', false)
            ->assertDontSee('7. Gallery');

        // Draft preview shows Hotel Billing System with contain fitting and NO Work & Insights
        $this->actingAs($clientUser)->get(route('client.cards.preview', ['card' => $card->id, 'draft' => 1]))
            ->assertOk()
            ->assertSee('Hotel Billing System')
            ->assertSee('₹14,999')
            ->assertSee('object-fit:contain', false)
            ->assertDontSee('Work &amp; Insights', false)
            ->assertDontSee('Hidden Draft Item');

        // Publish and verify across ALL THREE templates: Prestige, Elite, Nova
        $this->actingAs($clientUser)->post(route('client.cards.publish', $card))->assertRedirect();
        $productId = $card->services()->where('title', 'Hotel Billing System')->value('id');
        $this->assertNotNull($productId);

        foreach (['prestige', 'elite', 'nova'] as $tplKey) {
            $tpl = Template::where('key', $tplKey)->firstOrFail();
            $this->actingAs($clientUser)->post(route('client.cards.template', $card), [
                'template_id' => $tpl->id,
            ])->assertRedirect();

            $this->get('/c/hotel-card')
                ->assertOk()
                ->assertSee("tpl-{$tplKey}", false)
                ->assertSee('tl-srv-track', false)
                ->assertSee('tl-service-detail-sheet', false)
                ->assertSee('Hotel Billing System')
                ->assertSee('₹14,999')
                ->assertSee('object-fit:contain', false)
                ->assertSee($prodImgPath, false)
                ->assertSee('data-open-service-detail', false)
                ->assertSee('https://raotech.test/hotel-billing', false)
                ->assertSee('https://github.com/raotech', false)
                ->assertDontSee('View Work &amp; Insights', false)
                ->assertDontSee('id="work"', false)
                ->assertDontSee('id="tl-gallery-sheet"', false)
                ->assertDontSee('Hidden Draft Item');
        }

        // Send Enquiry via WhatsApp — pre-fills Hotel Billing System & stores ZERO personal data in DB!
        $waRes = $this->postJson('/c/hotel-card/enquiry', [
            'name' => 'Amit Patel',
            'phone' => '+919800112233',
            'email' => 'amit@hotel.test',
            'service_id' => $productId,
            'channel' => 'whatsapp',
            'message' => 'Please share a demo of the Hotel Billing System.',
        ]);
        $waRes->assertOk()->assertJson(['ok' => true, 'channel' => 'whatsapp']);
        $this->assertStringContainsString('https://wa.me/919822001122', $waRes->json('redirect_url'));
        $this->assertStringContainsString('Hotel%20Billing%20System', $waRes->json('redirect_url'));
        $this->assertDatabaseMissing('enquiries', ['name' => 'Amit Patel']);

        // Send Enquiry via Email — returns mailto: link & stores ZERO personal data in DB!
        $mailRes = $this->postJson('/c/hotel-card/enquiry', [
            'name' => 'Sneha Rao',
            'phone' => '+919811223344',
            'service_id' => $productId,
            'channel' => 'email',
            'message' => 'Send pricing brochure please.',
        ]);
        $mailRes->assertOk()->assertJson(['ok' => true, 'channel' => 'email']);
        $this->assertStringStartsWith('mailto:sales@raotech.test', $mailRes->json('redirect_url'));
        $this->assertStringContainsString('Hotel%20Billing%20System', $mailRes->json('redirect_url'));
        $this->assertDatabaseMissing('enquiries', ['name' => 'Sneha Rao']);

        // Cross-tenant isolation stays enforced
        $this->actingAs($otherUser)->get(route('client.cards.edit', $card))->assertForbidden();
    }
}
