<?php

use App\Models\News;
use App\Services\Content\NewsSlideSync;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1) Opis slajdu bywa dłuższy niż 255 znaków (formularz slajdu przyjmuje 500, lead z „Zakończ leada” do 500) — kolumna text → TEXT.
 * 2) Slajdy zrobione z aktualności dostają aktualny opis: tylko lead oznaczony „Zakończ leada”, bez niego pusty (bez ramki partnera);
 *    wcześniej zapisane opisy były ucięte razem z ramką „Materiał partnera…” i po jej wycięciu zostawało samo „Gdy…”.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hero_slides')) {
            return;
        }

        Schema::table('hero_slides', function (Blueprint $table) {
            $table->text('text')->nullable()->change();
        });

        if (! Schema::hasTable('news')) {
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
        // Bez cofania: skrócenie kolumny ucięłoby dłuższe opisy.
    }
};
