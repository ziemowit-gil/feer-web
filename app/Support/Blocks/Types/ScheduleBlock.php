<?php

namespace App\Support\Blocks\Types;

use App\Support\Blocks\BlockType;
use App\Support\Blocks\Field;
use Carbon\CarbonImmutable;

/**
 * „Harmonogram projektu”: zadania z okresem realizacji (od–do), opisem, osobą odpowiedzialną i statusem.
 * Status liczy się sam z dat (strefa Europe/Warsaw): planowane, w toku, zakończone; redakcja może go ustawić ręcznie.
 * Na stronie lista uporządkowana z <time datetime> i statusem jako kropka + tekst.
 */
class ScheduleBlock extends BlockType
{
    public const STATUSES = ['planned' => 'Planowane', 'progress' => 'W toku', 'done' => 'Zakończone'];

    public function key(): string
    {
        return 'schedule';
    }

    public function title(): string
    {
        return 'Harmonogram projektu';
    }

    public function icon(): string
    {
        return 'calendar-days';
    }

    public function description(): string
    {
        return 'Zadania projektu z okresem realizacji, opisem i statusem, który zmienia się sam według dat.';
    }

    public function keywords(): array
    {
        return ['harmonogram', 'zadania', 'terminy', 'projekt', 'etapy', 'plan', 'kamienie milowe', 'schedule'];
    }

    public function fields(): array
    {
        return [
            Field::text('title', 'Tytuł sekcji (opcjonalnie)', 200)->placeholder('Np. Harmonogram projektu'),
            Field::level('level', 'Poziom tytułu', 2),
            Field::toggle('show_status', 'Pokazuj status zadań (planowane, w toku, zakończone)', true),
            Field::repeater('items', 'Zadania', [
                Field::text('task', 'Nazwa zadania', 200)->required(),
                Field::date('start', 'Początek'),
                Field::date('end', 'Koniec'),
                Field::textarea('text', 'Opis (opcjonalnie)', 800),
                Field::text('owner', 'Kto realizuje (opcjonalnie)', 160),
                Field::select('status', 'Status', ['auto' => 'Według dat', 'planned' => 'Planowane', 'progress' => 'W toku', 'done' => 'Zakończone'], 'auto')
                    ->help('„Według dat” zmienia status sam: przed początkiem — planowane, między datami — w toku, po końcu — zakończone.'),
            ], 'Zadanie', 1, 40),
        ];
    }

    protected function rules(array $attrs): array
    {
        $errors = [];
        foreach ($attrs['items'] as $i => $item) {
            if ($item['start'] !== '' && $item['end'] !== '' && $item['end'] < $item['start']) {
                $errors[] = 'Zadanie '.($i + 1).': koniec nie może być przed początkiem.';
            }
        }

        return $errors;
    }

    /** Status zadania: ręczny albo z dat; null, gdy bez dat i bez ręcznego statusu. */
    public static function status(array $item, ?CarbonImmutable $today = null): ?string
    {
        if (($item['status'] ?? 'auto') !== 'auto') {
            return $item['status'];
        }

        $today = ($today ?? CarbonImmutable::now('Europe/Warsaw'))->toDateString();
        $start = $item['start'] ?? '';
        $end = $item['end'] ?? '';

        return match (true) {
            $end !== '' && $end < $today => 'done',
            $start !== '' && $start > $today => 'planned',
            $start !== '' || $end !== '' => 'progress',
            default => null,
        };
    }

    public static function formatDate(string $date): string
    {
        return $date === '' ? '' : CarbonImmutable::parse($date)->locale('pl')->isoFormat('D MMMM YYYY');
    }

    public function summary(array $attrs): string
    {
        $count = count($attrs['items'] ?? []);

        return trim(($attrs['title'] ?? '') !== '' ? $attrs['title'].' — ' : '').$count.' '.($count === 1 ? 'zadanie' : ($count % 10 >= 2 && $count % 10 <= 4 && ($count % 100 < 10 || $count % 100 >= 20) ? 'zadania' : 'zadań'));
    }
}
