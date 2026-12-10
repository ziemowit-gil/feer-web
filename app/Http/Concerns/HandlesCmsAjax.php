<?php

namespace App\Http\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deklaratywny AJAX weCMS (jak `data-request` w October CMS): skrypt resources/js/wecms-ajax.js wysyła POST
 * z nagłówkami X-WECMS-Request, X-WECMS-Handler (np. onCreate) i X-WECMS-Partials, a ta akcja wywołuje
 * handler kontrolera, renderuje wskazane partiale i zwraca jedną odpowiedź JSON:
 * {ok, partials: {nazwa: html}, flash: [{type, message}], redirect, data}.
 *
 * Trasa: Route::cmsAjax('przekierowania/ajax', Kontroler::class) (App\Providers\CmsAjaxServiceProvider) —
 * w grupie panelu dziedziczy logowanie i uprawnienia, a token CSRF sprawdza zwykły middleware grupy web.
 *
 * Handler: publiczna metoda `on[A-Z]…` kontrolera, dostaje Request (i parametry trasy przez kontener). Zwraca
 * tablicę danych dla partiali, odpowiedź przekierowania albo nic. Partiale tylko z `partials.` i prefiksów
 * z `$cmsAjaxPartials` kontrolera (np. 'admin.redirects.partials.').
 */
trait HandlesCmsAjax
{
    /** @var array<int, array{type:string, message:string}> */
    private array $cmsAjaxFlash = [];

    private ?string $cmsAjaxRedirect = null;

    /** @var array<string, mixed> */
    private array $cmsAjaxData = [];

    public function cmsAjax(Request $request): JsonResponse
    {
        // Instancja kontrolera bywa współdzielona (trasa ją pamięta, Octane, testy) — stan z poprzedniego żądania nie przechodzi.
        $this->cmsAjaxFlash = [];
        $this->cmsAjaxRedirect = null;
        $this->cmsAjaxData = [];

        if ($request->header('X-WECMS-Request') !== '1') {
            return $this->cmsAjaxError('To nie jest żądanie AJAX SektorCMS.', 400);
        }

        $handler = (string) $request->header('X-WECMS-Handler', '');
        if (! $this->cmsAjaxHandlerAllowed($handler)) {
            return $this->cmsAjaxError('Nieznana akcja.', 404);
        }

        $partials = $this->cmsAjaxPartialNames((string) $request->header('X-WECMS-Partials', ''));
        if ($partials === null) {
            return $this->cmsAjaxError('Niedozwolony fragment widoku.', 400);
        }

        try {
            $result = app()->call([$this, $handler], ['request' => $request] + ($request->route()?->parameters() ?? []));
        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
                'flash' => [],
            ], 422);
        }

        if ($result instanceof RedirectResponse) {
            $this->cmsRedirect($result->getTargetUrl());
            $result = [];
        } elseif ($result instanceof Response) {
            return $result instanceof JsonResponse ? $result : $this->cmsAjaxError('Handler zwrócił nieobsługiwaną odpowiedź.', 500);
        }
        $vars = is_array($result) ? $result : [];

        $rendered = [];
        foreach ($partials as $name) {
            $rendered[$name] = View::make($name, $vars)->render();
        }

        return response()->json([
            'ok' => true,
            'partials' => (object) $rendered,
            'flash' => $this->cmsAjaxFlash,
            'redirect' => $this->cmsAjaxRedirect,
            'data' => (object) $this->cmsAjaxData,
        ]);
    }

    /** Komunikat dla komponentu powiadomień (zdarzenie `wecms:flash`). Typy: success, error, info, warning. */
    protected function cmsFlash(string $message, string $type = 'success'): void
    {
        $this->cmsAjaxFlash[] = ['type' => in_array($type, ['success', 'error', 'info', 'warning'], true) ? $type : 'info', 'message' => $message];
    }

    protected function cmsRedirect(string $url): void
    {
        $this->cmsAjaxRedirect = $url;
    }

    /** Dodatkowe dane do JSON-a (klucz `data`) — tylko to, co jawnie podasz, nigdy całe modele. */
    protected function cmsData(array $data): void
    {
        $this->cmsAjaxData = $data + $this->cmsAjaxData;
    }

    /** Prefiksy widoków, które ten kontroler może zwracać jako partiale (oprócz globalnego `partials.`). */
    protected function cmsAjaxPartialPrefixes(): array
    {
        return array_merge(['partials.'], property_exists($this, 'cmsAjaxPartials') ? (array) $this->cmsAjaxPartials : []);
    }

    private function cmsAjaxHandlerAllowed(string $handler): bool
    {
        if (! preg_match('/^on[A-Z][a-zA-Z0-9_]*$/', $handler) || ! method_exists($this, $handler)) {
            return false;
        }
        $method = new ReflectionMethod($this, $handler);

        return $method->isPublic() && ! $method->isStatic() && ! $method->isAbstract();
    }

    /**
     * Nazwy partiali z nagłówka (rozdzielone „&”) albo null, gdy któraś jest niedozwolona.
     *
     * @return array<int, string>|null
     */
    private function cmsAjaxPartialNames(string $header): ?array
    {
        $names = array_values(array_unique(array_filter(array_map('trim', explode('&', $header)), fn ($n) => $n !== '')));
        if (count($names) > 10) {
            return null;
        }
        $prefixes = $this->cmsAjaxPartialPrefixes();
        foreach ($names as $name) {
            $ok = preg_match('/^[a-z0-9_-]+(\.[a-z0-9_-]+)*$/', $name)
                && collect($prefixes)->contains(fn ($p) => str_starts_with($name, $p) && strlen($name) > strlen($p))
                && View::exists($name);
            if (! $ok) {
                return null;
            }
        }

        return $names;
    }

    private function cmsAjaxError(string $message, int $status): JsonResponse
    {
        return response()->json(['ok' => false, 'message' => $message, 'errors' => (object) [], 'flash' => [['type' => 'error', 'message' => $message]]], $status);
    }
}
