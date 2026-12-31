<?php

namespace Tests\Feature;

use Database\Seeders\CoreCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $this->seed(CoreCatalogSeeder::class);

        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee(config('app.name', 'Socialoop'))
            ->assertSee('Privacy Policy')
            ->assertSee('Terms of Use')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Content-Security-Policy');

        $this->get('/privacy')->assertStatus(200)->assertSee('Privacy Policy');
        $this->get('/terms')->assertStatus(200)->assertSee('Terms of Use');
        $this->get('/login')->assertStatus(200)->assertSee('Client &amp; Admin Portal', false);
    }
}
