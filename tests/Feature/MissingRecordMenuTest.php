<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\NavItem;
use App\Models\Project;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Nieistniejące działanie, kategoria i strona dają 404 także wtedy, gdy menu ma panele i listy rozwijane. */
class MissingRecordMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Closure::bind(function () { static::$cached = null; }, null, SiteSetting::class)();
        config(['app.debug' => false]);
    }

    public function test_nieistniejacy_adres_daje_404_z_menu_dzialan(): void
    {
        $category = Category::create(['name' => 'Szkolenia', 'slug' => 'szkolenia-x']);
        Project::create(['category_id' => $category->id, 'title' => 'Kurs', 'slug' => 'kurs-x', 'is_published' => true]);
        NavItem::create(['label' => 'Działania', 'url' => '/dzialania', 'type' => 'projects', 'location' => 'main', 'is_mega' => true, 'is_active' => true, 'order' => 1]);
        NavItem::create(['label' => 'Strony', 'url' => '#', 'type' => 'pages', 'location' => 'main', 'is_active' => true, 'order' => 2]);

        foreach ([route('projects.show', 'nie-ma-takiego'), route('categories.show', 'nie-ma-takiej'), url('/nie-ma-takiej-strony')] as $url) {
            $this->get($url)->assertNotFound()->assertSee('Działania');
        }
    }
}
