<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Bloki dokładane do edytora blokowego przez moduły (np. „Zbiórki online”).
 * Moduł rejestruje dostawcę w EditorBlocks::extend(); dostawca dostaje Stronę, którą edytujemy (albo null),
 * i zwraca grupę bloków:
 *   ['key' => 'zbiorki', 'label' => 'Zbiórki online', 'first' => bool (grupa na górze „Wstaw”),
 *    'kind' => ['re' => '^\\[zbiorka', 'label' => …, 'icon' => …, 'where' => …, 'empty' => …],
 *    'items' => [['key', 'title', 'icon', 'desc', 'keywords', 'code'], …]]
 * Każdy blok zapisuje się jako zwykły blok „Shortcode” (z podglądem na żywo), więc nie wymaga zmian w rendererze.
 */
final class EditorBlocks
{
    /** @var list<callable> */
    private static array $providers = [];

    public static function extend(callable $provider): void
    {
        self::$providers[] = $provider;
    }

    public static function flush(): void
    {
        self::$providers = [];
    }

    /** Konfiguracja dla block-editor.js (config.moduleBlocks). */
    public static function forEditor(mixed $record = null): array
    {
        $out = ['categories' => [], 'items' => [], 'kinds' => [], 'groups' => [], 'first' => false];
        foreach (self::$providers as $provider) {
            $group = rescue(fn () => $provider($record), null, false);
            if (! is_array($group) || empty($group['key']) || empty($group['items'])) {
                continue;
            }
            $cat = 'mod_' . $group['key'];
            $out['categories'][$cat] = (string) ($group['label'] ?? $group['key']);
            $out['first'] = $out['first'] || ! empty($group['first']);
            if (! empty($group['kind'])) {
                $out['kinds'][] = $group['kind'];
            }
            $items = [];
            foreach ($group['items'] as $it) {
                if (empty($it['key']) || empty($it['code'])) {
                    continue;
                }
                $items[] = [
                    'key' => $group['key'] . '_' . $it['key'],
                    'cat' => $cat,
                    'title' => (string) ($it['title'] ?? $it['key']),
                    'icon' => (string) ($it['icon'] ?? 'puzzle-piece'),
                    'desc' => (string) ($it['desc'] ?? ''),
                    'keywords' => array_values((array) ($it['keywords'] ?? [])),
                    'code' => (string) $it['code'],
                ];
            }
            $out['items'] = array_merge($out['items'], $items);
            $out['groups'][] = ['label' => $out['categories'][$cat], 'items' => array_map(fn ($i) => ['code' => $i['code'], 'title' => $i['title']], $items)];
        }

        return $out;
    }
}
