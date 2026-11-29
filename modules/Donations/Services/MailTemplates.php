<?php

declare(strict_types=1);

namespace Modules\Donations\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use Modules\Donations\Mail\DonationMail;

/**
 * Maile do darczyńców z wizualnego edytora (panel → E-maile).
 *
 * Treść maila to tekst z Teksty (klucz *_body). Starsze treści są zwykłym tekstem (akapity rozdzielone pustą linią),
 * nowe — HTML z edytora wizualnego. HTML przechodzi przez białą listę (akapity, nagłówki, listy, pogrubienia, linki,
 * przyciski), a zmienne (:name, :amount…) są wstawiane już po oczyszczeniu i escapowane, więc dane darczyńcy nie
 * wstrzykną znaczników. Wygląd (logo, kolor, stopka) jest wspólny dla wszystkich maili i ustawiany w tym samym ekranie.
 */
final class MailTemplates
{
    /** Wiadomości: klucz => [nazwa w panelu, kiedy wychodzi, zmienne]. */
    public const MESSAGES = [
        'email.thanks' => ['Podziękowanie za wpłatę', 'Po każdej opłaconej wpłacie jednorazowej i pierwszej cyklicznej.', ['name', 'amount', 'campaign', 'date', 'frequency', 'manage_url', 'org_name']],
        'email.renewal' => ['Kolejna wpłata cykliczna', 'Po pobraniu kolejnej miesięcznej wpłaty.', ['name', 'amount', 'campaign', 'date', 'frequency', 'manage_url', 'org_name']],
        'email.manage' => ['Link do zarządzania wpłatami', 'Gdy darczyńca poprosi o link na stronie samoobsługi.', ['url', 'minutes', 'org_name']],
        'email.charge_failed' => ['Nieudane pobranie wpłaty', 'Gdy nie uda się pobrać wpłaty cyklicznej i będzie kolejna próba.', ['name', 'amount', 'campaign', 'card', 'reason', 'manage_url', 'org_name']],
        'email.charge_stopped' => ['Wstrzymana wpłata cykliczna', 'Po kilku nieudanych próbach pobrania.', ['name', 'amount', 'campaign', 'card', 'reason', 'manage_url', 'org_name']],
        'email.card_expiring' => ['Karta niedługo wygaśnie', 'Miesiąc przed końcem ważności karty.', ['name', 'amount', 'campaign', 'card', 'expires', 'manage_url', 'org_name']],
        'email.cancelled' => ['Anulowana wpłata cykliczna', 'Po anulowaniu wpłaty cyklicznej.', ['name', 'amount', 'campaign', 'manage_url', 'org_name']],
    ];

    /** Opisy zmiennych do menu „Wstaw zmienną”. */
    public const VARIABLES = [
        'name' => 'imię darczyńcy',
        'amount' => 'kwota',
        'campaign' => 'nazwa zbiórki',
        'date' => 'data wpłaty',
        'frequency' => 'jednorazowo / co miesiąc',
        'manage_url' => 'adres strony zarządzania wpłatami',
        'org_name' => 'nazwa organizacji',
        'url' => 'link do zarządzania (ważny przez chwilę)',
        'minutes' => 'ważność linku w minutach',
        'card' => 'karta (np. Visa •••• 4242)',
        'expires' => 'data ważności karty',
        'reason' => 'powód odmowy z banku',
    ];

    private const ALLOWED = ['p', 'h2', 'h3', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'u', 'br', 'a', 'blockquote'];

    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'svg', 'math', 'template', 'noscript', 'head', 'title', 'meta', 'link', 'img'];

    /** Przykładowe dane do podglądu i maila testowego. */
    public static function sampleVars(string $locale = 'pl'): array
    {
        return [
            'name' => 'Anna',
            'amount' => Money::format(5000, 'PLN'),
            'campaign' => 'Kalendarz 2027',
            'date' => now()->format('d.m.Y'),
            'frequency' => Texts::get('form.monthly', [], $locale),
            'manage_url' => route('donations.manage.request'),
            'org_name' => Settings::orgName(),
            'url' => route('donations.manage.request') . '?przyklad=1',
            'minutes' => (int) config('donations.manage_link_minutes', 120),
            'card' => 'Visa •••• 4242',
            'expires' => now()->addMonth()->format('m/Y'),
            'reason' => 'brak środków',
        ];
    }

    public static function isHtml(?string $text): bool
    {
        return (bool) preg_match('~<(p|h2|h3|ul|ol|li|strong|b|em|i|u|br|a|blockquote)\b~i', (string) $text);
    }

    /** Wygląd maili (wspólny dla wszystkich wiadomości). */
    public static function layout(?array $override = null): array
    {
        $s = Settings::all();
        $accent = (string) ($override['mail_accent'] ?? $s['mail_accent'] ?? '');
        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
            $accent = '#1D1D1A';
        }
        $logo = trim((string) ($override['mail_logo'] ?? $s['mail_logo'] ?? ''));
        if ($logo !== '' && ! preg_match('~^(https?://|/)~i', $logo)) {
            $logo = '';
        }
        if (str_starts_with($logo, '/')) {
            $logo = url($logo); // w mailu potrzebny pełny adres
        }

        return [
            'accent' => $accent,
            // Tekst przycisku: biały, gdy ma kontrast co najmniej 4,5:1, inaczej prawie czarny.
            'accent_text' => Themes::contrast($accent, '#FFFFFF') >= 4.5 ? '#FFFFFF' : '#1D1D1A',
            'logo' => $logo,
            'logo_alt' => Settings::orgName(),
            'footer' => trim((string) ($override['mail_footer'] ?? $s['mail_footer'] ?? '')),
        ];
    }

    /** Gotowy mail do wysłania (temat + HTML + wersja tekstowa). */
    public static function make(string $key, array $vars, string $locale = 'pl', ?string $subjectTemplate = null, ?string $bodyTemplate = null, ?array $layout = null): DonationMail
    {
        $subjectTemplate ??= Texts::get($key . '_subject', [], $locale);
        $bodyTemplate ??= Texts::get($key . '_body', [], $locale);
        $subject = self::substitute($subjectTemplate, $vars, false);
        [$html, $text] = self::renderBody($bodyTemplate, $vars, $layout ?? self::layout());

        return new DonationMail($subject, $text, $locale, $html, $layout ?? self::layout());
    }

    /** @return array{0: string, 1: string} HTML treści (style w znacznikach, pod klienty poczty) i wersja tekstowa */
    public static function renderBody(string $template, array $vars, array $layout): array
    {
        if (self::isHtml($template)) {
            $clean = self::clean($template);
            $html = self::inlineStyles(self::substitute($clean, $vars, true), $layout);

            return [$html, self::toText($html)];
        }
        // Starszy zwykły tekst: akapity, pogrubione linki.
        $text = self::substitute($template, $vars, false);
        $html = preg_replace('~(https?://[^\s<]+)~', '<a href="$1" style="color:#1752BF;font-weight:bold">$1</a>', nl2br(e($text)));

        return [(string) $html, $text];
    }

    /** Treść do edytora wizualnego: HTML po oczyszczeniu albo zwykły tekst zamieniony na akapity. */
    public static function toEditorHtml(string $template): string
    {
        if (self::isHtml($template)) {
            return self::clean($template);
        }
        $paras = preg_split("/\n{2,}/", str_replace("\r", '', trim($template))) ?: [];

        return implode('', array_map(fn ($p) => '<p>' . nl2br(e($p), false) . '</p>', array_filter($paras, fn ($p) => trim($p) !== '')));
    }

    /** Biała lista znaczników; atrybuty: tylko href (http/https/mailto/tel albo :zmienna) i data-button na linku. */
    public static function clean(?string $html): string
    {
        if (blank($html)) {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="dn-mail-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('dn-mail-root');
        if (! $root) {
            return e(strip_tags($html));
        }
        self::walk($root);
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    private static function walk(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                    $node->removeChild($child);
                    continue;
                }
                // div/span z edytora (np. po Enterze w niektórych przeglądarkach) — div jako akapit, span rozpakowany.
                if ($tag === 'div') {
                    $p = $child->ownerDocument->createElement('p');
                    while ($child->firstChild) {
                        $p->appendChild($child->firstChild);
                    }
                    $node->replaceChild($p, $child);
                    $child = $p;
                    $tag = 'p';
                }
                if (! in_array($tag, self::ALLOWED, true)) {
                    self::walk($child);
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }
                $keep = [];
                if ($tag === 'a') {
                    $href = trim($child->getAttribute('href'));
                    if (preg_match('~^(https?://|mailto:|tel:|:[a-z_]+$)~i', $href)) {
                        $keep['href'] = $href;
                    }
                    if ($child->getAttribute('data-button') === '1') {
                        $keep['data-button'] = '1';
                    }
                }
                foreach (iterator_to_array($child->attributes) as $attr) {
                    $child->removeAttribute($attr->nodeName);
                }
                foreach ($keep as $k => $v) {
                    $child->setAttribute($k, $v);
                }
                if ($tag === 'a' && ! isset($keep['href'])) {
                    // Link bez bezpiecznego adresu — zostaje sam tekst.
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }
                self::walk($child);
            }
        }
    }

    /** :zmienne → wartości; w HTML escapowane (także w href). Dłuższe nazwy pierwsze (:manage_url przed :url). */
    public static function substitute(string $template, array $vars, bool $html): string
    {
        uksort($vars, fn ($a, $b) => strlen((string) $b) <=> strlen((string) $a));
        foreach ($vars as $k => $v) {
            $template = str_replace(':' . $k, $html ? e((string) $v) : (string) $v, $template);
        }

        return $template;
    }

    /** Style w znacznikach (klienty poczty ignorują <style>): akapity, nagłówki, linki, przyciski w kolorze maila. */
    private static function inlineStyles(string $html, array $layout): string
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="dn-mail-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $doc->getElementById('dn-mail-root');
        if (! $root) {
            return $html;
        }
        $styles = [
            'p' => 'margin:0 0 16px', 'h2' => 'margin:24px 0 12px;font-size:22px;line-height:1.3', 'h3' => 'margin:20px 0 8px;font-size:18px;line-height:1.3',
            'ul' => 'margin:0 0 16px;padding-left:24px', 'ol' => 'margin:0 0 16px;padding-left:24px', 'li' => 'margin:0 0 6px',
            'blockquote' => 'margin:0 0 16px;padding:8px 16px;border-left:4px solid ' . $layout['accent'] . ';background:#F3F4F6',
        ];
        foreach ($root->getElementsByTagName('*') as $el) {
            $tag = strtolower($el->tagName);
            if ($tag === 'a') {
                $el->setAttribute('style', $el->getAttribute('data-button') === '1'
                    ? 'display:inline-block;padding:12px 24px;border-radius:6px;background:' . $layout['accent'] . ';color:' . $layout['accent_text'] . ';font-weight:bold;text-decoration:none'
                    : 'color:#1752BF;font-weight:bold;text-decoration:underline');
                $el->removeAttribute('data-button');
            } elseif (isset($styles[$tag])) {
                $el->setAttribute('style', $styles[$tag]);
            }
        }
        $out = '';
        foreach (iterator_to_array($root->childNodes) as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    /** Wersja tekstowa z HTML-a: akapity i punkty w osobnych liniach, link jako „tekst (adres)”. */
    public static function toText(string $html): string
    {
        $html = preg_replace_callback('~<a\b[^>]*href="([^"]*)"[^>]*>(.*?)</a>~is', function ($m) {
            $text = trim(strip_tags($m[2]));
            $url = html_entity_decode($m[1]);

            return $text === '' || $text === $url ? $url : $text . ' (' . $url . ')';
        }, $html);
        $html = preg_replace('~<li\b[^>]*>~i', '- ', (string) $html);
        $html = preg_replace('~<br\s*/?>~i', "\n", (string) $html);
        $html = preg_replace('~</(p|h2|h3|li|blockquote|ul|ol)>~i', "\n\n", (string) $html);
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace("/\n{3,}/", "\n\n", preg_replace("/[ \t]+\n/", "\n", $text)));
    }
}
