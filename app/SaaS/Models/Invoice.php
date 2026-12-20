<?php

namespace App\SaaS\Models;

use App\Multitenancy\Tenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Multitenancy\Models\Concerns\UsesLandlordConnection;

/**
 * Faktura FA(3) do należności (kwoty w groszach). Dane sprzedawcy i nabywcy są zapisane w chwili wystawienia,
 * XML w kolumnie `xml`, stan wysyłki do KSeF w `ksef_*` (App\SaaS\Ksef\KsefSender).
 */
class Invoice extends Model
{
    use UsesLandlordConnection;

    public const STATUSES = [
        'pending' => 'Czeka na wysyłkę do KSeF',
        'sent' => 'Wysłana, czeka na numer KSeF',
        'accepted' => 'W KSeF',
        'rejected' => 'Odrzucona przez KSeF',
        'error' => 'Błąd wysyłki',
    ];

    protected $table = 'saas_invoices';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'seller' => 'array',
            'buyer' => 'array',
            'issued_on' => 'date',
            'period_from' => 'date',
            'period_to' => 'date',
            'paid_on' => 'date',
            'due_on' => 'date',
            'amount_net' => 'integer',
            'amount_vat' => 'integer',
            'amount_gross' => 'integer',
            'ksef_sent_at' => 'datetime',
            'ksef_accepted_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function canSend(): bool
    {
        return in_array($this->ksef_status, ['pending', 'error', 'rejected'], true);
    }

    public function needsAttention(): bool
    {
        return in_array($this->ksef_status, ['error', 'rejected'], true);
    }

    public function statusLabel(): string
    {
        if ($this->ksef_status === 'pending' && ! config('sektorcms.ksef.enabled')) {
            return 'Czeka na wysyłkę (KSeF wyłączony)';
        }

        return self::STATUSES[$this->ksef_status] ?? $this->ksef_status;
    }

    public function dotClass(): string
    {
        return match ($this->ksef_status) {
            'accepted' => 'dot-ok',
            'pending', 'sent' => 'dot-warn',
            default => 'dot-danger',
        };
    }

    public function buyerName(): string
    {
        return (string) ($this->buyer['name'] ?? '—');
    }

    public function fileName(string $suffix = ''): string
    {
        return str_replace('/', '-', $this->number).$suffix.'.xml';
    }

    public static function nextNumber(CarbonInterface $date): string
    {
        $base = config('sektorcms.invoices.number_prefix', 'FV').'/'.$date->format('Y/m').'/';
        $count = static::query()->where('number', 'like', $base.'%')->count();

        do {
            $number = $base.str_pad((string) ++$count, 4, '0', STR_PAD_LEFT);
        } while (static::query()->where('number', $number)->exists());

        return $number;
    }
}
