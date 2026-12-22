<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\HeroSlide;
use App\Models\NavItem;
use App\Models\News;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Treść ogólnodostępnego dema SektorCMS: fikcyjna „Fundacja Przykładowa” zbudowana na DatabaseSeeder i przykładach
 * typów stron, bez nazwy FEER i bez prawdziwych danych. Hasła kont są losowe: do panelu wchodzi się przez /demo-panel.
 *
 * Czyści i zakłada treść od nowa, więc działa tylko na pustej bazie albo na demie (DEMO_PUBLIC=true):
 *
 *   php artisan migrate:fresh --force && php artisan db:seed --class=SektorCmsDemoSeeder --force
 */
class SektorCmsDemoSeeder extends Seeder
{
    private const NAME = 'Fundacja Przykładowa';

    public function run(): void
    {
        abort_if(! config('demo.enabled') && News::withoutGlobalScopes()->exists(), 403,
            'SektorCmsDemoSeeder działa tylko na pustej bazie albo przy DEMO_PUBLIC=true.');

        $this->call([DatabaseSeeder::class, PageTypesDemoSeeder::class, NgoSupportFormSeeder::class]);

        $this->replaceOrganizationName();
        $this->settings();
        $this->users();
        $this->content();
        $this->assignToMainSite();
    }

    private function settings(): void
    {
        SiteSetting::query()->orderBy('id')->firstOrFail()->forceFill([
            'site_name' => self::NAME,
            'tagline' => 'Działamy lokalnie',
            'meta_description' => 'Przykładowa strona organizacji w SektorCMS.',
            'site_template' => 'ngo',
            'allow_indexing' => false,
            'cookie_banner_enabled' => false,
            'two_factor_required_admins' => false,
            'contact_address' => 'ul. Przykładowa 1',
            'contact_city' => '00-000 Przykładowo',
            'contact_email' => 'kontakt@example.org',
            'contact_phone' => '+48 000 000 000',
            'facebook_url' => null, 'instagram_url' => null, 'linkedin_url' => null, 'youtube_url' => null, 'twitter_url' => null,
        ])->save();
    }

    private function users(): void
    {
        foreach (['admin' => ['Anna Demo', User::ROLE_ADMIN], 'redaktor' => ['Marek Demo', User::ROLE_CONTENT_EDITOR], 'bip' => ['Ewa Demo', User::ROLE_BIP_EDITOR]] as $login => [$name, $role]) {
            User::where('email', $login.'@demo.feer.org.pl')->firstOrFail()
                ->forceFill(['name' => $name, 'role' => $role, 'password' => Hash::make(Str::random(40))])->save();
        }
    }

    private function content(): void
    {
        $news = [
            ['Ruszają zapisy na wiosenne warsztaty', 'Od marca spotykamy się w każdy wtorek. Liczba miejsc jest ograniczona.',
                '<p>Od marca spotykamy się w każdy wtorek o 17.00.</p><h4>Jak się zapisać</h4><p>Formularz znajdziesz <a href="/kontakt">tutaj</a>.</p>'],
            ['Szukamy wolontariuszy do świetlicy', 'Dwie godziny w tygodniu wystarczą, żeby pomóc dzieciom w lekcjach.',
                '<h2>Kogo szukamy</h2><p>Osób, które lubią uczyć. <a href="/kontakt">Kliknij tutaj</a>, żeby napisać.</p>'],
            ['Jak nam poszło w tym roku? Podsumowanie', 'Ile osób skorzystało z zajęć i na co wydaliśmy darowizny.',
                '<h2>Zajęcia</h2><p>W tym roku prowadziliśmy zajęcia w dwóch świetlicach.</p>'],
        ];
        foreach (News::withoutGlobalScopes()->orderBy('id')->take(3)->get() as $i => $item) {
            [$title, $excerpt, $content] = $news[$i];
            $item->forceFill(compact('title', 'excerpt', 'content') + ['slug' => Str::slug($title)])->save();
        }

        $slides = [
            ['Razem zmieniamy naszą okolicę', 'Warsztaty, wolontariat i wsparcie dla sąsiadów.', 1],
            ['Czytamy, uczymy się, pomagamy', 'Zajęcia w świetlicy są bezpłatne.', 2],
            ['Zostań z nami na dłużej', 'Szukamy wolontariuszy na nowy rok.', 0],
        ];
        // Pierwszy slajd ma zdjęcie bez ludzi, dlatego trafia na koniec.
        foreach (HeroSlide::withoutGlobalScopes()->orderBy('id')->take(3)->get() as $i => $slide) {
            [$title, $text] = $slides[($i + 2) % 3];
            $slide->forceFill(['title' => $title, 'text' => $text, 'order' => ($i + 2) % 3])->save();
        }

        NavItem::withoutGlobalScopes()->delete();
        foreach (['O nas' => '/o-organizacji', 'Działania' => '/dzialania', 'Aktualności' => '/aktualnosci', 'Przykłady stron' => '/przyklady-typow-stron', 'Kontakt' => '/kontakt', 'Wesprzyj nas' => '/wsparcie'] as $label => $url) {
            NavItem::create(['label' => $label, 'url' => $url, 'type' => 'link', 'location' => 'main', 'is_active' => true, 'order' => NavItem::count() + 1]);
        }

        foreach (Page::withoutGlobalScopes()->where('title', 'like', 'Przykład: %')->get() as $page) {
            $page->forceFill(['title' => Str::ucfirst(str_replace(' — ', ': ', Str::after($page->title, 'Przykład: ')))])->saveQuietly();
        }

        $admin = User::where('role', User::ROLE_ADMIN)->value('id');
        $editor = User::where('role', User::ROLE_CONTENT_EDITOR)->value('id');
        foreach ([['Opisy zdjęć w galerii z pikniku', 'todo'], ['Tekst o naborze wolontariuszy', 'in_progress'], ['Sprawozdanie roczne w BIP', 'todo'], ['Baner zbiórki na stronie głównej', 'done']] as $i => [$title, $status]) {
            Task::create(['title' => $title, 'status' => $status, 'priority' => $i ? 'normal' : 'high', 'assigned_to' => $i % 2 ? $admin : $editor, 'created_by' => $admin, 'due_date' => now()->addDays(3 + $i)->toDateString()]);
        }
    }

    /** Teksty z DatabaseSeeder i PageTypesDemoSeeder są o Fundacji FEER: w demie organizacja jest zmyślona. */
    private function replaceOrganizationName(): void
    {
        $map = [
            'Fundacji FEER' => 'Fundacji Przykładowej', 'Fundacją FEER' => 'Fundacją Przykładową', 'Fundację FEER' => 'Fundację Przykładową',
            'Fundacja FEER' => self::NAME, 'spółpraca z FEER' => 'spółpraca z nami', ' FEER' => ' Fundacji',
        ];
        $skip = ['id', 'slug', 'type', 'email', 'password'];

        foreach (['pages', 'news', 'projects', 'events', 'faqs', 'bip_documents', 'form_definitions', 'hero_slides', 'site_settings', 'educational_materials', 'quick_actions', 'volunteer_ads', 'polls', 'partners', 'gallery_images'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach (DB::table($table)->get() as $row) {
                $changes = [];
                foreach ((array) $row as $column => $value) {
                    if (! in_array($column, $skip, true) && is_string($value) && str_contains($value, 'FEER')) {
                        $changes[$column] = strtr($value, $map);
                    }
                }
                if ($changes) {
                    DB::table($table)->where('id', $row->id)->update($changes);
                }
            }
        }
    }

    /** DatabaseSeeder nie wypełnia site_id, a listy na stronie pokazują tylko treść bieżącej witryny. */
    private function assignToMainSite(): void
    {
        $site = SiteSetting::query()->orderBy('id')->value('id');
        foreach (Schema::getTableListing(schemaQualified: false) as $table) {
            if (Schema::hasColumn($table, 'site_id')) {
                DB::table($table)->whereNull('site_id')->update(['site_id' => $site]);
            }
        }
    }
}
