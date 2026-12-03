<?php

use App\Http\Controllers\Admin\NewsController;
use App\Models\News;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Jednorazowo: slajdy slidera dodane z listy aktualności przed f7d62c30 nie mają leadu.
 * Slajd z aktualności rozpoznajemy po adresie przycisku (…/aktualnosci/{slug}) w tej samej witrynie;
 * uzupełniamy tylko pusty tekst — ręcznie wpisanych opisów nie ruszamy.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hero_slides') || ! Schema::hasTable('news')) {
            return;
        }

        DB::table('hero_slides')
            ->where(fn ($q) => $q->whereNull('text')->orWhere('text', ''))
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
                $lead = $news ? NewsController::sliderLead($news) : null;
                if ($lead) {
                    DB::table('hero_slides')->where('id', $slide->id)->update(['text' => $lead, 'updated_at' => now()]);
                }
            });
    }

    public function down(): void
    {
        // Uzupełniony tekst zostaje — nie da się odróżnić go od wpisanego ręcznie po fakcie.
    }
};
