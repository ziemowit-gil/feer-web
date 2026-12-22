<?php

namespace Tests\Feature\Admin;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventFormLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_form_has_content_column_and_publication_panel(): void
    {
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();

        $html = $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get(route('admin.wydarzenia.create'))->assertOk()->getContent();

        foreach (['data-pe-section="korzysci"', 'data-pe-section="faq"', 'aria-label="Publikacja wydarzenia"', 'name="draft" value="1"', 'Dostępność treści'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        // Pola publikacji leżą w formularzu wydarzenia.
        $form = substr($html, strpos($html, 'id="event-form"'), strpos($html, '</form>', strpos($html, 'id="event-form"')) - strpos($html, 'id="event-form"'));
        $this->assertStringContainsString('name="is_published"', $form);
    }

    /** Każde pole przyjmowane przez EventRequest jest w formularzu, po jednym razie, wewnątrz <form>. */
    public function test_formularz_ma_wszystkie_pola_i_wskazuje_bledy(): void
    {
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));

        $html = $this->get(route('admin.wydarzenia.create'))->assertOk()->getContent();
        $form = substr($html, strpos($html, 'id="event-form"'));
        $form = substr($form, 0, strpos($form, '</form>'));
        foreach (['title', 'lead', 'description', 'benefits', 'show_benefits', 'type', 'price_info', 'starts_at', 'ends_at', 'mode', 'location', 'latitude', 'longitude', 'online_url',
            'hide_registration', 'capacity', 'capacity_note', 'registration_url', 'registration_cta_label', 'szo_form_slug', 'contact_email', 'facilitator_id', 'facilitator_name', 'facilitator_role',
            'facilitator_photo', 'facilitator_bio', 'facilitator_website', 'facilitator_linkedin', 'facilitator_facebook', 'facilitator_instagram', 'facilitator_twitter',
            'audience', 'order', 'is_published', 'is_featured'] as $field) {
            $this->assertSame(1, preg_match_all('/\sname="'.$field.'"/', $form), $field);
        }
        $this->assertStringContainsString("'recurrence_type'", $form);
        $this->assertStringContainsString('faqs[${i}][question]', $form);

        $this->from(route('admin.wydarzenia.create'))->followingRedirects()
            ->post(route('admin.wydarzenia.store'), ['title' => '', 'mode' => 'stacjonarnie'])
            ->assertOk()->assertSee('Popraw te pola')->assertSee('href="#title"', false)->assertSee('href="#location"', false);
    }
}
