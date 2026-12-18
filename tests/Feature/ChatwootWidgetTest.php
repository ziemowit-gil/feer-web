<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatwootWidgetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \Closure::bind(function () {
            static::$cached = null;
        }, null, SiteSetting::class)();

        Page::create(['title' => 'Start', 'slug' => 'start', 'type' => 'standard', 'is_published' => true]);
    }

    public function test_no_widget_without_configuration(): void
    {
        $this->get('/start')->assertOk()->assertDontSee('chatwootSDK', false);
    }

    public function test_widget_rendered_with_trimmed_url_and_token(): void
    {
        SiteSetting::current()->update([
            'chatwoot_url' => 'https://chatwoot.example.org/',
            'chatwoot_website_token' => 'abcDEF123',
        ]);

        $this->get('/start')->assertOk()
            ->assertSee('"https:\/\/chatwoot.example.org"', false)
            ->assertSee('"abcDEF123"', false)
            ->assertSee("locale: 'pl'", false);
    }

    public function test_widget_needs_both_fields(): void
    {
        SiteSetting::current()->update(['chatwoot_url' => 'https://chatwoot.example.org', 'chatwoot_website_token' => null]);

        $this->assertNull(SiteSetting::current()->fresh()->chatwootConfig());
    }
}
