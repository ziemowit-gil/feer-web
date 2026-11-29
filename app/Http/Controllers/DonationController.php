<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Models\SiteSetting;
use App\Services\DonationService;
use App\Services\Przelewy24Client;
use App\Support\FundraisingTexts;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/**
 * Strona „Darowizna jednorazowa" (/wsparcie/darowizna): formularz wpłaty
 * online przez Przelewy24, dane do przelewu tradycyjnego, druk przelewu (PDF)
 * i lista ostatnich wpłat.
 *
 * Metody: show(), store(), thanks(), retry(), receipt(), slip().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class DonationController extends Controller
{
    /** Najniższa i najwyższa kwota wpłaty online (PLN). */
    public const MIN_AMOUNT = 5;
    public const MAX_AMOUNT = 50000;

    public function show(Przelewy24Client $przelewy24): View|RedirectResponse
    {
        // Moduł „Darowizny i zbiórki” zastępuje stary formularz (P24 → SZO), gdy jest aktywny.
        if ($moduleUrl = self::moduleUrl()) {
            return redirect()->to($moduleUrl);
        }

        $recent = Donation::forCurrentSite()->paid()->latest('paid_at')->limit(6)->get();

        return view('donation.show', [
            'amounts' => SiteSetting::current()->donationAmounts(),
            'impacts' => SiteSetting::current()->donationImpacts(),
            'recent' => $recent,
            'onlineEnabled' => $przelewy24->configured(),
            'minAmount' => self::MIN_AMOUNT,
            'maxAmount' => self::MAX_AMOUNT,
        ]);
    }

    public function store(Request $request, DonationService $donations): RedirectResponse
    {
        if ($moduleUrl = self::moduleUrl()) {
            return redirect()->to($moduleUrl);
        }

        $data = $request->validate([
            'amount' => ['required'],
            'amount_other' => ['nullable', 'required_if:amount,other', 'numeric', 'min:' . self::MIN_AMOUNT, 'max:' . self::MAX_AMOUNT],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9 +()\-]{6,}$/'],
            'visibility' => ['required', 'in:name,anonymous'],
            'consent_rodo' => ['accepted'],
            'consent_newsletter' => ['nullable', 'boolean'],
        ], [
            'amount_other.required_if' => 'Wpisz kwotę darowizny.',
            'amount_other.min' => 'Najniższa kwota to :min zł.',
            'amount_other.max' => 'Najwyższa kwota online to :max zł — większą darowiznę prosimy przekazać przelewem.',
            'consent_rodo.accepted' => 'Zaznacz zgodę na przetwarzanie danych osobowych.',
            'phone.regex' => 'Numer telefonu może zawierać tylko cyfry, spacje i znaki + ( ) -.',
            'visibility.required' => 'Wybierz, czy pokazać Twoje imię na liście wpłat.',
        ], [
            'first_name' => 'imię',
            'last_name' => 'nazwisko',
            'email' => 'e-mail',
            'phone' => 'numer telefonu',
        ]);

        if ($data['amount'] !== 'other' && ! ctype_digit((string) $data['amount'])) {
            return back()->withInput()->withErrors(['amount' => 'Wybierz kwotę z listy albo wpisz własną.']);
        }

        $amount = $data['amount'] === 'other'
            ? (float) $data['amount_other']
            : (float) $data['amount'];

        if ($data['amount'] !== 'other' && ! in_array((int) $amount, SiteSetting::current()->donationAmounts(), true)) {
            return back()->withInput()->withErrors(['amount' => 'Wybierz kwotę z listy albo wpisz własną.']);
        }

        try {
            $url = $donations->initiate([
                'amount_grosze' => (int) round($amount * 100),
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'is_anonymous' => $data['visibility'] === 'anonymous',
                'consent_newsletter' => $request->boolean('consent_newsletter'),
            ], $request->ip());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('donation_error', $e->getMessage());
        }

        return redirect()->away($url);
    }

    /**
     * Powrót z Przelewy24. Status bywa jeszcze „pending" — webhook dociera
     * zwykle po kilku sekundach, więc strona mówi o tym wprost zamiast
     * udawać, że płatność się nie udała.
     */
    /** Adres zbiórki modułu, gdy moduł zastępuje stare darowizny; null = stary formularz działa jak dotąd. */
    private static function moduleUrl(): ?string
    {
        if (! class_exists(\Modules\Donations\Support\SupportPage::class) || ! \Modules\Donations\Support\SupportPage::replacesCore()) {
            return null;
        }
        $campaign = \Modules\Donations\Support\SupportPage::campaign();

        return $campaign ? route('donations.show', $campaign) : null;
    }

    public function thanks(Donation $donation): View
    {
        abort_unless($donation->site_id === SiteSetting::current()->id, 404);

        $texts = FundraisingTexts::for($donation->campaign);

        return view('fundraising.thanks', [
            'donation' => $donation,
            'campaign' => $donation->campaign,
            'texts' => $texts,
            'vars' => $texts->vars($donation),
            'retryUrl' => route('donation.retry', $donation),
            'refreshUrl' => route('donation.thanks', $donation),
            'shareUrl' => route('donation.show'),
            'canRetry' => true,
        ]);
    }

    /** Ponowienie nieudanej płatności ogólnej (bez zbiórki). */
    public function retry(Request $request, Donation $donation, DonationService $donations): RedirectResponse
    {
        abort_unless($donation->site_id === SiteSetting::current()->id && ! $donation->campaign_id, 404);

        if ($donation->isPaid()) {
            return redirect()->route('donation.thanks', $donation);
        }

        try {
            $url = $donations->retry($donation, $request->ip());
        } catch (RuntimeException $e) {
            return redirect()->route('donation.thanks', $donation)->with('donation_error', CampaignController::errorText($e, null));
        }

        return $url ? redirect()->away($url) : redirect()->route('donation.thanks', $donation);
    }

    /**
     * Potwierdzenie darowizny (PDF) — tylko dla zaksięgowanych wpłat. Adres
     * zawiera losowy identyfikator wpłaty (UUID), więc nie da się go zgadnąć.
     */
    public function receipt(Donation $donation)
    {
        abort_unless($donation->isPaid(), 404);

        $settings = SiteSetting::current();
        $texts = FundraisingTexts::for($donation->campaign);

        return Pdf::loadView('fundraising.receipt', [
            'siteSettings' => $settings,
            'donation' => $donation,
            'texts' => $texts,
            'vars' => $texts->vars($donation),
        ])->setPaper('a4')->download((\Illuminate\Support\Str::slug($texts->get('pdf_filename', $texts->vars($donation))) ?: 'potwierdzenie-darowizny')
            .'-'.($donation->paid_at ?? now())->format('Y-m-d').'.pdf');
    }

    /** Wypełniony druk przelewu tradycyjnego (PDF) z danymi organizacji. */
    public function slip(Request $request)
    {
        $settings = SiteSetting::current();
        abort_unless(filled($settings->bank_account_number), 404);

        $amount = (float) str_replace(',', '.', (string) $request->query('kwota', ''));
        $amount = ($amount >= 1 && $amount <= 1000000) ? $amount : null;

        return Pdf::loadView('donation.slip', [
            'siteSettings' => $settings,
            'amount' => $amount,
            'title' => config('szo.donation_purpose', 'Darowizna na cele statutowe'),
        ])->setPaper('a4')->download('druk-przelewu.pdf');
    }
}
