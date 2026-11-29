<?php

declare(strict_types=1);

namespace Modules\Donations\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Modules\Donations\Services\Locale;
use Modules\Donations\Services\MailTemplates;
use Modules\Donations\Services\ModuleAccess;
use Modules\Donations\Services\Settings;
use Modules\Donations\Services\Texts;

/** Wizualny edytor maili do darczyńców: treść i temat w językach, wygląd (logo, kolor, stopka), podgląd i mail testowy. */
class MailController extends AdminController
{
    public function edit(Request $request): View
    {
        $key = array_key_exists((string) $request->query('wiadomosc'), MailTemplates::MESSAGES) ? (string) $request->query('wiadomosc') : 'email.thanks';
        $locales = Locale::enabled();
        $locale = array_key_exists((string) $request->query('jezyk'), $locales) ? (string) $request->query('jezyk') : 'pl';
        $overrides = Texts::overrides();

        return view('donations::admin.mails', [
            'messages' => MailTemplates::MESSAGES,
            'key' => $key,
            'locale' => $locale,
            'locales' => $locales,
            'subject' => Texts::get($key . '_subject', [], $locale),
            'bodyHtml' => MailTemplates::toEditorHtml(Texts::get($key . '_body', [], $locale)),
            'changed' => collect(MailTemplates::MESSAGES)->keys()->mapWithKeys(fn ($k) => [$k => filled($overrides[$k . '_subject'] ?? null) || filled($overrides[$k . '_body'] ?? null)])->all(),
            'isDefault' => blank($overrides[$key . '_subject'][$locale] ?? null) && blank($overrides[$key . '_body'][$locale] ?? null),
            'variables' => array_intersect_key(MailTemplates::VARIABLES, array_flip(MailTemplates::MESSAGES[$key][2])),
            'layout' => MailTemplates::layout(),
            'settings' => Settings::all(),
            'canLayout' => ModuleAccess::can($request->user(), 'settings.manage'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        if ($request->boolean('reset')) {
            Texts::saveOne($data['key'] . '_subject', $data['locale'], null);
            Texts::saveOne($data['key'] . '_body', $data['locale'], null);
            $message = 'Przywrócono domyślny tekst wiadomości.';
        } else {
            Texts::saveOne($data['key'] . '_subject', $data['locale'], $data['subject']);
            $body = MailTemplates::clean($data['body'] ?? '');
            // Pusta treść (same znaczniki) = tekst domyślny.
            Texts::saveOne($data['key'] . '_body', $data['locale'], trim(strip_tags($body)) === '' ? null : $body);
            $message = 'Zapisano wiadomość „' . MailTemplates::MESSAGES[$data['key']][0] . '”.';
        }

        return redirect()->route('admin.donations_module.mails.edit', ['wiadomosc' => $data['key'], 'jezyk' => $data['locale']])->with('status', $message);
    }

    public function layout(Request $request): RedirectResponse
    {
        abort_unless(ModuleAccess::can($request->user(), 'settings.manage'), 403);
        $data = $request->validate([
            'mail_logo' => ['nullable', 'string', 'max:500', 'regex:~^(https?://|/)~i'],
            'mail_accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'mail_footer' => ['nullable', 'string', 'max:1000'],
        ], ['mail_logo.regex' => 'Adres logo musi zaczynać się od https:// albo od ukośnika (plik z biblioteki mediów).', 'mail_accent.regex' => 'Kolor podaj w zapisie #RRGGBB.']);
        foreach (['mail_logo', 'mail_accent', 'mail_footer'] as $k) {
            Settings::set($k, trim((string) ($data[$k] ?? '')));
        }

        return back()->with('status', 'Zapisano wygląd maili.');
    }

    /** Podgląd na żywo: mail z przykładowymi danymi z treści, która jest teraz w edytorze (bez zapisu). */
    public function preview(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $mail = $this->mailFromRequest($request, $data);

        return response()->json(['html' => $mail->render(), 'subject' => $mail->subjectLine]);
    }

    public function test(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $to = (string) $request->user()->email;
        try {
            Mail::to($to)->send($this->mailFromRequest($request, $data));
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Nie udało się wysłać maila testowego: ' . $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'message' => 'Wysłano mail testowy na adres ' . $to . ' (z przykładowymi danymi).']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'key' => ['required', 'in:' . implode(',', array_keys(MailTemplates::MESSAGES))],
            'locale' => ['required', 'in:' . implode(',', array_keys(Locale::enabled()))],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:30000'],
        ]);
    }

    private function mailFromRequest(Request $request, array $data): \Modules\Donations\Mail\DonationMail
    {
        $layout = MailTemplates::layout($request->has('mail_accent') ? $request->only(['mail_logo', 'mail_accent', 'mail_footer']) : null);
        $subject = filled($data['subject'] ?? null) ? $data['subject'] : Texts::get($data['key'] . '_subject', [], $data['locale']);
        $body = filled(strip_tags((string) ($data['body'] ?? ''))) ? (string) $data['body'] : Texts::get($data['key'] . '_body', [], $data['locale']);

        return MailTemplates::make($data['key'], MailTemplates::sampleVars($data['locale']), $data['locale'], $subject, $body, $layout);
    }
}
