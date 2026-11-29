<?php

declare(strict_types=1);

namespace Modules\Donations\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Donations\Concerns\HasTranslations;

class BankAccount extends Model
{
    use HasTranslations;

    protected $table = 'dn_bank_accounts';

    protected $guarded = ['id'];

    protected $casts = ['label' => 'array', 'transfer_title' => 'array', 'is_active' => 'boolean'];

    /** IBAN bez spacji, wielkimi literami. */
    public function compactIban(): string
    {
        return strtoupper((string) preg_replace('/\s+/', '', $this->iban));
    }

    /** IBAN w blokach po 4 znaki (czytelny dla ludzi i czytników ekranu). */
    public function formattedIban(): string
    {
        return trim(chunk_split($this->compactIban(), 4, ' '));
    }
}
