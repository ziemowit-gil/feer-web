<?php

namespace Tests\Feature;

use App\Models\User;

/** Rola „Edytor bloga”: tylko moduł Blog (pulpit, wpisy, kategorie, autorzy, komentarze), bez innych modułów i ustawień. */
class BlogEditorRoleTest extends BlogTestCase
{
    public function test_edytor_bloga_ma_tylko_blog(): void
    {
        $editor = User::factory()->create(['role' => User::ROLE_BLOG_EDITOR]);
        $this->assertSame('Edytor bloga', User::ROLES[User::ROLE_BLOG_EDITOR]);
        $this->assertTrue($editor->canAccessModule('blog'));
        $this->assertFalse($editor->canAccessModule('news'));
        $this->assertFalse($editor->canAccessModule('pages'));

        $this->actingAs($editor);
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.wiem.dashboard'));
        $this->get(route('admin.wiem.dashboard'))->assertOk();
        $this->get(route('admin.wiem-feer.index'))->assertOk();
        $this->get(route('admin.wiem-feer.create'))->assertOk()->assertSee('Import z Worda');
        $this->get(route('admin.komentarze-bloga.index'))->assertOk();
        $this->get(route('admin.newsy.index'))->assertForbidden();
        $this->get(route('admin.ustawienia.edit'))->assertForbidden();
    }

    public function test_administrator_moze_nadac_role(): void
    {
        $this->actingAs($this->admin());
        $this->get(route('admin.uzytkownicy.create'))->assertOk()->assertSee('Edytor bloga');
    }

    public function test_edytor_bloga_jako_dodatek_do_innej_roli(): void
    {
        $coordinator = User::factory()->create(['role' => User::ROLE_COORDINATOR]);
        $this->assertFalse($coordinator->canAccessModule('blog'));

        $this->actingAs($this->admin());
        $this->get(route('admin.uzytkownicy.edit', $coordinator))->assertOk()->assertSee('Także edytor bloga');
        $this->put(route('admin.uzytkownicy.update', $coordinator), [
            'name' => $coordinator->name, 'email' => $coordinator->email, 'role' => User::ROLE_COORDINATOR, 'blog_editor' => '1',
        ])->assertSessionHasNoErrors();

        $coordinator->refresh();
        $this->assertTrue($coordinator->blog_editor);
        $this->assertTrue($coordinator->canAccessModule('blog'));
        $this->assertTrue($coordinator->canAccessModule('events'), 'moduły roli zostają');
        $this->assertFalse($coordinator->canAccessModule('news'));
        $this->actingAs($coordinator)->get(route('admin.wiem-feer.index'))->assertOk();
    }

    public function test_przycisk_opublikuj_publikuje_nowy_wpis(): void
    {
        $this->actingAs($this->admin());
        $this->get(route('admin.wiem-feer.create'))->assertOk()->assertSee('Opublikuj')->assertSee('Zapisz szkic');
        $this->post(route('admin.wiem-feer.store'), [
            'title' => 'Pierwszy wpis', 'body_format' => 'markdown', 'body_markdown' => "## Witajcie\n\nTreść wpisu.",
            'publish_now' => '1', 'after_save' => 'close',
        ])->assertSessionHasNoErrors();
        $article = \Modules\Blog\Models\BlogArticle::where('title', 'Pierwszy wpis')->firstOrFail();
        $this->assertTrue((bool) $article->is_published);
        $this->assertNotNull($article->published_at);
        $this->get('/wiem')->assertOk()->assertSee('Pierwszy wpis');
    }

    public function test_historia_wersji_wpisu_bloga(): void
    {
        $this->actingAs($this->admin());
        $article = $this->article('Wpis', ['body' => '<p>Pierwsza treść.</p>']);
        $article->update(['body' => '<p>Druga treść.</p>']);

        $this->assertSame(2, $article->revisions()->count());
        $this->assertSame(2, \App\Models\ContentRevision::query()->where('revisionable_type', $article->getMorphClass())->count(), 'wersje w głównej bazie');
        $this->get(route('admin.wiem-feer.edit', $article))->assertOk()->assertSee(route('admin.historia.index', ['type' => 'blog_article', 'id' => $article->id]), false);
        $this->get(route('admin.historia.index', ['type' => 'blog_article', 'id' => $article->id]))->assertOk()->assertSee('Wpis bloga');

        $first = $article->revisions()->get()->last();
        $this->post(route('admin.historia.restore', ['type' => 'blog_article', 'id' => $article->id, 'revision' => $first->id]))->assertRedirect();
        $this->assertSame('<p>Pierwsza treść.</p>', $article->fresh()->body);
    }
}
