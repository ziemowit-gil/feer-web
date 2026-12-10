<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Data ważności treści (wpis, nabór, oferta, regulamin) i to, co dzieje się po niej (`expiry_action`):
 *  - `archive` (domyślnie): treść znika z list i menu, trafia do /archiwum; pod swoim adresem zostaje z banerem,
 *  - `notice`: treść zostaje na listach, a na górze strony pojawia się baner „Uwaga: … zakończył się [data]”.
 *
 * Działa bez crona: zapytania porównują datę z bieżącym czasem w strefie Europe/Warsaw (formularze zapisują
 * czas lokalny bez strefy). `content:auto-archive` dodatkowo oznacza wygasłe treści jako archiwalne w panelu.
 * Model może nadpisać `expiryColumn()` (np. `closes_at` — sama data, ważna do końca dnia) i `expiryNoticeSubject()`.
 */
trait HasExpiry
{
    public const EXPIRY_TIMEZONE = 'Europe/Warsaw';

    public const EXPIRY_ACTIONS = [
        'archive' => 'Przenieś do archiwum',
        'notice' => 'Zostaw i pokaż baner o zakończeniu',
    ];

    /** @var array<string, bool> */
    protected static array $expiryColumnsCache = [];

    /** Przedłużenie ważności treści, którą archiwizacja już oznaczyła, przywraca ją z archiwum. */
    public static function bootHasExpiry(): void
    {
        static::saving(function ($model) {
            $column = $model->expiryColumn();
            if (! $model->exists || ! $model->isDirty($column) || $model->isExpired()) {
                return;
            }
            $before = (clone $model)->setRawAttributes($model->getRawOriginal());
            if (! $before->isExpired()) {
                return;
            }
            if ($model->getAttribute('is_archived')) {
                $model->setAttribute('is_archived', false);
            }
            if ($model->getAttribute('archived_at')) {
                $model->setAttribute('archived_at', null);
            }
        });
    }

    public function expiryColumn(): string
    {
        return 'expires_at';
    }

    /** Podmiot banera, np. „ten nabór zakończył się” — bez daty. */
    public function expiryNoticeSubject(): string
    {
        return 'ta treść straciła ważność';
    }

    /** Czy tabela ma kolumnę `expiry_action` (wdrożenie bywa bez migracji). */
    public static function hasExpiryActionColumn(): bool
    {
        $table = (new static)->getTable();

        return static::$expiryColumnsCache[$table] ??= Schema::hasColumn($table, 'expiry_action');
    }

    /** Czy tabela ma kolumnę daty ważności (strony dostają ją dopiero migracją). */
    public static function hasExpiryDateColumn(): bool
    {
        $model = new static;
        $key = $model->getTable().'.'.$model->expiryColumn();

        return static::$expiryColumnsCache[$key] ??= Schema::hasColumn($model->getTable(), $model->expiryColumn());
    }

    public static function expiryNow(): Carbon
    {
        return Carbon::now(self::EXPIRY_TIMEZONE);
    }

    protected function expiryIsDateOnly(): bool
    {
        return in_array($this->getCasts()[$this->expiryColumn()] ?? null, ['date', 'immutable_date'], true);
    }

    /** Chwila wygaśnięcia w strefie Europe/Warsaw (sama data = do końca tego dnia). */
    public function expiryMoment(): ?Carbon
    {
        $value = $this->getAttribute($this->expiryColumn());
        if (! $value instanceof \DateTimeInterface) {
            return null;
        }
        $moment = Carbon::parse($value->format('Y-m-d H:i:s'), self::EXPIRY_TIMEZONE);

        return $this->expiryIsDateOnly() ? $moment->endOfDay() : $moment;
    }

    /** Data dla czytelnika: „10 grudnia 2026” (z godziną, gdy nie jest to sama data ani północ). */
    public function expiryDateLabel(): string
    {
        $moment = $this->expiryMoment();
        if (! $moment) {
            return '';
        }
        $withTime = ! $this->expiryIsDateOnly() && $moment->format('H:i') !== '00:00';

        return $moment->locale('pl')->isoFormat($withTime ? 'D MMMM YYYY, [godz.] H:mm' : 'D MMMM YYYY');
    }

    public function expiryAction(): string
    {
        return ($this->getAttribute('expiry_action') ?? null) === 'notice' ? 'notice' : 'archive';
    }

    public function isExpired(): bool
    {
        $moment = $this->expiryMoment();

        return $moment !== null && $moment->lte(self::expiryNow());
    }

    /** Wygasła i ma trafić do archiwum (znika z list i menu). */
    public function isExpiredToArchive(): bool
    {
        return $this->isExpired() && $this->expiryAction() === 'archive';
    }

    /** Wyrażenie „wygasło” dla zapytania (bez warunku na akcję). */
    protected function applyExpiredCondition(Builder $query): void
    {
        $column = $query->getModel()->qualifyColumn($this->expiryColumn());
        $now = self::expiryNow();
        $query->whereNotNull($column);
        $this->expiryIsDateOnly()
            ? $query->whereDate($column, '<', $now->toDateString())
            : $query->where($column, '<=', $now->format('Y-m-d H:i:s'));
    }

    /** Treści widoczne na listach: bez daty, przed datą albo wygasłe z banerem (`notice`). */
    public function scopeNotExpired(Builder $query): Builder
    {
        if (! static::hasExpiryDateColumn()) {
            return $query;
        }
        $action = $query->getModel()->qualifyColumn('expiry_action');

        return $query->where(function (Builder $q) use ($action) {
            $q->whereNot(fn (Builder $e) => $this->applyExpiredCondition($e));
            if (static::hasExpiryActionColumn()) {
                $q->orWhere($action, 'notice');
            }
        });
    }

    /** Treści wygasłe, które mają trafić do archiwum. */
    public function scopeExpiredToArchive(Builder $query): Builder
    {
        if (! static::hasExpiryDateColumn()) {
            return $query->whereRaw('1 = 0');
        }
        $action = $query->getModel()->qualifyColumn('expiry_action');
        $this->applyExpiredCondition($query);
        if (static::hasExpiryActionColumn()) {
            $query->where(fn (Builder $q) => $q->whereNull($action)->orWhere($action, '!=', 'notice'));
        }

        return $query;
    }
}
