<?php

namespace App\Console\Commands\SektorCms;

use App\Console\Commands\SektorCms\Concerns\RequiresTenancy;
use App\SaaS\Models\Activity;
use App\SaaS\Models\LandlordUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AdminCreate extends Command
{
    use RequiresTenancy;

    protected $signature = 'sektorcms:admin-create
        {email : e-mail do logowania}
        {name? : imię i nazwisko}
        {--password= : hasło (co najmniej 12 znaków)}
        {--generate : wylosuj hasło i pokaż je raz}';

    protected $description = 'Zakłada konto w panelu SektorCMS albo ustawia nowe hasło istniejącemu';

    public function handle(): int
    {
        if ($this->tenancyMissing()) {
            return self::FAILURE;
        }

        $email = strtolower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => 'required|email'])->fails()) {
            $this->error("Niepoprawny e-mail „{$email}”.");

            return self::FAILURE;
        }

        $generated = (bool) $this->option('generate');
        $password = (string) ($this->option('password') ?: ($generated ? Str::password(20, symbols: false) : $this->secret('Hasło (co najmniej 12 znaków)')));

        if (mb_strlen($password) < 12) {
            $this->error('Hasło musi mieć co najmniej 12 znaków. Bez terminala użyj --password albo --generate.');

            return self::FAILURE;
        }

        $user = LandlordUser::query()->firstOrNew(['email' => $email]);
        $isNew = ! $user->exists;
        $user->fill([
            'name' => $this->argument('name') ?: ($user->name ?: $email),
            'password' => $password,
            'is_active' => true,
        ])->save();

        Activity::record($isNew ? 'admin.created' : 'admin.password', ($isNew ? 'Dodano osobę do panelu (konsola): ' : 'Nowe hasło do panelu (konsola): ').$email);

        $this->info(($isNew ? 'Założono konto ' : 'Ustawiono nowe hasło dla ').$email.'.');
        $this->line('Panel: '.config('sektorcms.central_url').'/'.trim((string) config('sektorcms.panel_path', 'panel'), '/'));

        if ($generated) {
            $this->line('Hasło (pokazane tylko teraz): '.$password);
        }

        return self::SUCCESS;
    }
}
