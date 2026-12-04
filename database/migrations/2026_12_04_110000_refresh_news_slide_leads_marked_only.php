<?php

use App\Models\News;
use App\Services\Content\NewsSlideSync;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Opis slajdu z aktualności to tylko lead oznaczony „Zakończ leada”. Slajdy, które dostały wcześniej zajawkę
 * albo początek treści, dostają teraz oznaczony lead albo pusty opis.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hero_slides') || ! Schema::hasTable('news')) {
            return;
        }

        DB::table('hero_slides')
            ->where('button_url', 'like', '%/aktualnosci/%')
            ->orderBy('id')
            ->get(['id', 'site_id', 'button_url'])
            ->each(function ($slide) {
                $path = parse_url($slide->button_url, PHP_URL_PATH) ?: '';
                if (! preg_match('#/aktualnosci/([^/]+)/?$#', $path, $m)) {
                    return;
                }
                $news = News::query()
                    ->when($slide->site_id, fn ($q) => $q->where('site_id', $slide->site_id))
                    ->where('slug', rawurldecode($m[1]))
                    ->first();
                if ($news) {
                    DB::table('hero_slides')->where('id', $slide->id)->update(['text' => NewsSlideSync::lead($news), 'updated_at' => now()]);
                }
            });
    }

    public function down(): void
    {
    }
};
