<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Szablon treści wielokrotnego użycia. Typ `page` to też gotowy układ bloków edytora blokowego (Block Preset):
 * `data.blocks` (+ `data.content` wyrenderowany do klasycznego edytora), wybierany jako układ startowy nowej
 * strony albo wstawiany w edytorze blokowym („Dodaj z szablonu”).
 */
class ContentTemplate extends Model
{
    protected $fillable = ['type', 'name', 'description', 'data'];

    protected $casts = ['data' => 'array'];

    /** Liczba bloków najwyższego poziomu w szablonie (0 — szablon z samym HTML). */
    public function blockCount(): int
    {
        return is_array($this->data['blocks'] ?? null) ? count($this->data['blocks']) : 0;
    }

    /** Aktualne bloki strony do zapisania jako szablon (bez bloków albo z nieaktualnymi — pusta tablica). */
    public static function pageBlocksOf(Page $page): array
    {
        return is_array($page->blocks) && $page->blocks !== []
            ? \App\Support\BlockRenderer::normalize($page->blocks)
            : [];
    }
}
