<?php

declare(strict_types=1);

namespace Modules\Bip\Models;

use App\Models\BipDocument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Dział menu przedmiotowego BIP (drzewo: parent_id). `key` łączy dział z dawną kategorią dokumentu
 * (BipDocument::CATEGORIES), żeby dokumenty sprzed modułu same trafiły do właściwego działu.
 */
class BipCategory extends Model
{
    use \App\Models\Concerns\BelongsToSite;
    use \App\Models\Concerns\LogsActivity;

    protected $fillable = ['parent_id', 'key', 'name', 'slug', 'description', 'is_required', 'order'];

    protected $casts = ['is_required' => 'boolean', 'order' => 'integer'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('order')->orderBy('name');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(BipDocument::class, 'bip_category_id');
    }

    /** Dział i wszystkie jego poddziały (id). @return array<int> */
    public function descendantIds(?Collection $all = null): array
    {
        $all ??= self::forCurrentSite()->get(['id', 'parent_id']);
        $ids = [$this->id];
        $queue = [$this->id];
        while ($queue) {
            $parent = array_shift($queue);
            foreach ($all->where('parent_id', $parent) as $child) {
                $ids[] = $child->id;
                $queue[] = $child->id;
            }
        }

        return $ids;
    }

    /** Ścieżka od korzenia do działu. @return array<int, self> */
    public function ancestry(): array
    {
        $path = [$this];
        $node = $this;
        $guard = 0;
        while ($node->parent_id && $guard++ < 10) {
            $node = $node->parent;
            if (! $node) {
                break;
            }
            array_unshift($path, $node);
        }

        return $path;
    }

    /** Najbliższy klucz dawnej kategorii w górę drzewa (do pola bip_documents.category). */
    public function legacyKey(): string
    {
        foreach (array_reverse($this->ancestry()) as $node) {
            if ($node->key && array_key_exists($node->key, BipDocument::CATEGORIES)) {
                return $node->key;
            }
        }

        return 'other';
    }

    public function url(): string
    {
        return bip_route('bip.category', $this->slug);
    }
}
