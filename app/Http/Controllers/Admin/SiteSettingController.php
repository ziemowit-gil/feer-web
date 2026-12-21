<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Support\Facades\Schema;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Panel admin: ustawienia serwisu — wygląd, moduły, dane kontaktowe, poczta, dostępność, SEO.
 *
 * Metody: edit(), update(), dev(), overwriteStrefa(), updateAdminPrefix(),
 *         mailTest(), regenerateEmergencyToken().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class SiteSettingController extends Controller
{
    /** Wyświetla formularz ustawień serwisu. */
    public function edit()
    {
        return view('admin.settings.edit', [
            'settings' => SiteSetting::current(),
            // Gdy adres /strefa zajmuje inna strona — panel pokaże prośbę o nadpisanie.
            'strefaConflict' => Page::strefaSlugConflict(),
        ]);
    }

    /** Wyświetla zakładkę deweloperską (diagnostyka, narzędzia debugowania). */
    public function dev()
    {
        return view('admin.settings.dev', [
            'settings' => SiteSetting::current(),
        ]);
    }

    /**
     * Nadpisuje stronę spod adresu /strefa jako „Strefę współpracownika"
     * (strona wewnętrzna, logowanie MS365). Wywoływane, gdy administrator
     * potwierdzi komunikat o zajętym adresie. Treść strony jest zachowywana,
     * jeśli istnieje; w przeciwnym razie ustawiana jest treść domyślna.
     */
    public function overwriteStrefa(): RedirectResponse
    {
        $page = Page::query()->where('slug', Page::STREFA_SLUG)->first() ?? new Page(['slug' => Page::STREFA_SLUG]);

        $previousTitle = $page->exists ? $page->title : null;

        $page->forceFill(Page::strefaAttributes());

        if (blank($page->content)) {
            $page->content = Page::STREFA_DEFAULT_CONTENT;
        }

        $page->save();

        $message = $previousTitle
            ? sprintf('Adres /strefa-wspolpracownika-feer nadpisany jako Strefa wspolpracownika (poprzednio: “%s”).', $previousTitle)
            : 'Utworzono Strefe wspolpracownika pod adresem /strefa-wspolpracownika-feer.';

        return redirect()->route('admin.ustawienia.edit', ['tab' => 'login'])->with('status', $message);
    }

    /**
     * Zablokowane opcje (`blocked_options`) z przełączników „dostępny / ukryty".
     * Żądanie niesie listę DOSTĘPNYCH wartości w allowed_options[grupa][];
     * reszta wartości grupy trafia do blokady. Opcje z UNBLOCKABLE_OPTIONS są
     * zawsze dostępne, a grupy nie da się ukryć w całości. Klucze spoza
     * blockableOptionGroups() zostają nietknięte (scalanie per grupa).
     *
     * @return array<string, list<string>>
     */
    private function blockedOptionsFromRequest(Request $request): array
    {
        $groups = SiteSetting::blockableOptionGroups();

        $rules = ['allowed_options' => ['nullable', 'array']];
        foreach ($groups as $group => $options) {
            $rules["allowed_options.{$group}"] = ['nullable', 'array'];
            $rules["allowed_options.{$group}.*"] = ['string', Rule::in(array_keys($options))];
        }
        $request->validate($rules);

        $blocked = SiteSetting::current()->blocked_options ?? [];
        $errors = [];

        foreach ($groups as $group => $options) {
            $allowed = array_unique(array_merge(
                (array) $request->input("allowed_options.{$group}", []),
                SiteSetting::UNBLOCKABLE_OPTIONS[$group] ?? [],
            ));
            $allowed = array_values(array_intersect(array_keys($options), $allowed));

            if ($allowed === []) {
                $label = SiteSetting::BLOCKABLE_GROUP_LABELS[$group] ?? $group;
                $errors["allowed_options.{$group}"] = "Nie można ukryć wszystkich opcji w grupie „{$label}” — zostaw dostępną co najmniej jedną.";

                continue;
            }

            $blocked[$group] = array_values(array_diff(array_keys($options), $allowed));
        }

        if ($errors !== []) {
            throw \Illuminate\Validation\ValidationException::withMessages($errors);
        }

        return $blocked;
    }

    /** Zapisuje wszystkie ustawienia serwisu (wygląd, moduły, kontakt, SEO, poczta, WCAG). */
    public function update(Request $request)
    {
        // Zapis jednej sekcji: przeglądarka przysyła nazwy pól aktywnej sekcji (_section_fields[]),
        // walidujemy i zapisujemy tylko je — błąd lub puste wymagane pole w innej sekcji nie blokuje zapisu.
        // Bez listy (stary formularz, testy) zapisujemy wszystko jak dotąd.
        $only = $this->sectionFields($request);

        $rules = [
            'site_name' => ['required', 'string', 'max:255'],
            'site_name_genitive' => ['nullable', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'site_url' => ['nullable', 'url', 'max:255'],
            'maintenance_mode' => ['sometimes', 'boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:2000'],
            'under_construction' => ['sometimes', 'boolean'],
            'mourning_mode' => ['sometimes', 'boolean'],
            'mourning_from' => ['nullable', 'date'],
            'mourning_until' => ['nullable', 'date', 'after_or_equal:mourning_from'],
            'under_construction_message' => ['nullable', 'string', 'max:2000'],
            'notice_title' => ['nullable', 'string', 'max:120'],
            'notice_text' => ['nullable', 'string', 'max:1000'],
            'notice_style' => ['nullable', 'in:info,warning'],
            'brand_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'brand_color_2' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'brand_color_3' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'brand_color_4' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'header_layout' => [
                'required',
                Rule::in(array_keys(SiteSetting::HEADER_LAYOUTS)),
                // Wartość już zapisana pozostaje dozwolona, choćby została zablokowana
                // później — inaczej samo zapisanie reszty ustawień by się wywalało.
                Rule::notIn(array_diff(SiteSetting::current()->blocked_options['header_layouts'] ?? [], [SiteSetting::current()->header_layout])),
            ],
            'content_editor' => ['required', Rule::in(array_keys(SiteSetting::EDITORS))],
            'microsoft_login_enabled' => ['sometimes', 'boolean'],
            'microsoft_only_login' => ['sometimes', 'boolean'],
            'microsoft_client_id' => ['nullable', 'string', 'max:255'],
            'microsoft_client_secret' => ['nullable', 'string', 'max:1000'],
            'microsoft_tenant_id' => ['nullable', 'string', 'max:255'],
            'google_login_enabled' => ['sometimes', 'boolean'],
            'google_client_id' => ['nullable', 'string', 'max:255'],
            'google_client_secret' => ['nullable', 'string', 'max:1000'],
            'member_login_enabled' => ['sometimes', 'boolean'],
            'passkey_login_enabled' => ['sometimes', 'boolean'],
            'sso_enabled' => ['sometimes', 'boolean'],
            'sso_only_login' => ['sometimes', 'boolean'],
            'sso_name' => ['nullable', 'string', 'max:120'],
            'sso_issuer' => ['nullable', 'url:https', 'max:255', 'required_if:sso_enabled,1'],
            'sso_client_id' => ['nullable', 'string', 'max:255', 'required_if:sso_enabled,1'],
            'sso_client_secret' => ['nullable', 'string', 'max:1000'],
            'sso_scopes' => ['nullable', 'string', 'max:255'],
            'member_allowed_domains' => ['nullable', 'string', 'max:500'],
            'szo_api_url' => ['nullable', 'url', 'max:255'],
            'cleantalk_enabled' => ['sometimes', 'boolean'],
            'cleantalk_access_key' => ['nullable', 'string', 'max:255'],
            'szo_enabled' => ['sometimes', 'boolean'],
            'szo_token' => ['nullable', 'string', 'max:1000'],
            'szo_default_form' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9\-_]*$/i'],
            'szo_donation_form' => ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9\-_]*$/i'],
            'szo_timeout' => ['nullable', 'integer', 'min:1', 'max:60'],
            'yubico_client_id' => ['nullable', 'string', 'max:255'],
            'yubico_secret_key' => ['nullable', 'string', 'max:1000'],
            'two_factor_required_admins' => ['sometimes', 'boolean'],
            'przelewy24_sandbox' => ['nullable', 'boolean'],
            'przelewy24_merchant_id' => ['nullable', 'string', 'max:255'],
            'przelewy24_pos_id' => ['nullable', 'string', 'max:255'],
            'przelewy24_crc' => ['nullable', 'string', 'max:1000'],
            'przelewy24_api_key' => ['nullable', 'string', 'max:1000'],
            'unsplash_access_key' => ['nullable', 'string', 'max:1000'],
            'cookie_banner_enabled' => ['sometimes', 'boolean'],
            'cookie_banner_text' => ['nullable', 'string', 'max:1000'],
            'show_cms_credit' => ['sometimes', 'boolean'],
            'footer_options' => ['nullable', 'array'],
            'footer_options.copyright' => ['nullable', 'string', 'max:200'],
            'footer_options.staff_url' => ['nullable', 'string', 'max:500', 'regex:~^(https?://\S+|/(?!/)\S*)$~i'],
            'footer_options.staff_label' => ['nullable', 'string', 'max:60'],
            'footer_options.show_accessibility' => ['nullable', 'boolean'],
            'footer_options.show_sitemap' => ['nullable', 'boolean'],
            'footer_options.show_cookies' => ['nullable', 'boolean'],
            'footer_options.show_rss' => ['nullable', 'boolean'],
            'footer_options.staff_link' => ['nullable', 'boolean'],
            'footer_options.show_admin_link' => ['nullable', 'boolean'],
            'header_options' => ['nullable', 'array'],
            'header_options.show_social' => ['nullable', 'boolean'],
            'header_options.social' => ['nullable', 'array', 'max:'.SiteSetting::HEADER_SOCIAL_MAX],
            'header_options.social.*' => ['string', Rule::in(array_keys(SiteSetting::SOCIAL_KEYS))],
            'header_options.show_cta' => ['nullable', 'boolean'],
            'header_options.cta_label' => ['nullable', 'string', 'max:60'],
            'header_options.cta_url' => ['nullable', 'string', 'max:500', 'regex:~^(https?://\S+|/(?!/)\S*)$~i'],
            'header_options.cta_icon' => ['nullable', 'string', Rule::in(array_keys(SiteSetting::HEADER_CTA_ICONS))],
            'header_options.icons' => ['nullable', 'array', 'max:'.SiteSetting::FEER_ICONS_MAX],
            'header_options.icons.*.icon' => ['required', 'string', Rule::in(array_keys(SiteSetting::FEER_ICON_CHOICES))],
            'header_options.icons.*.label' => ['nullable', 'string', 'max:60'],
            'header_options.icons.*.url' => ['required', 'string', 'max:500', 'regex:~^(https?://\S+|mailto:\S+@\S+|/(?!/)\S*)$~i'],
            'header_options.icons.*.header' => ['nullable', 'boolean'],
            'header_options.icons.*.footer' => ['nullable', 'boolean'],
            'mail_transport' => ['required', Rule::in(array_keys(SiteSetting::MAIL_TRANSPORTS))],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['nullable', 'string', 'max:255'],
            'mail_host' => ['nullable', 'string', 'max:255'],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:1000'],
            'mail_encryption' => ['nullable', Rule::in(['', 'tls', 'ssl'])],
            'msgraph_tenant_id' => ['nullable', 'string', 'max:100'],
            'msgraph_client_id' => ['nullable', 'string', 'max:100'],
            'msgraph_client_secret' => ['nullable', 'string', 'max:1000'],
            'msgraph_sender' => ['nullable', 'email', 'max:255'],
            'msgraph_save_to_sent' => ['sometimes', 'boolean'],
            'ngo_color'          => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'brand_skip_contrast' => ['sometimes', 'boolean'],
            'ngo_skip_contrast'  => ['nullable', 'boolean'],
            'nav_dark_text'      => ['sometimes', 'boolean'],
            'sub_brands' => ['nullable', 'array'],
            'sub_brands.*.name' => ['nullable', 'string', 'max:60'],
            'sub_brands.*.color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'remove_logo' => ['sometimes', 'boolean'],
            'logo_alt' => ['nullable', 'string', 'max:255'],
            'logo_only' => ['sometimes', 'boolean'],
            // Ikona strony (App\Support\SiteIcon): kwadrat, z którego powstają favicon.ico, ikona iPhone'a i ikony aplikacji.
            'site_icon' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096', 'dimensions:ratio=1,min_width='.\App\Support\SiteIcon::MIN_SIZE],
            'remove_site_icon' => ['sometimes', 'boolean'],
            'site_favicon' => ['nullable', 'file', 'extensions:ico', 'mimes:ico', 'max:512'],
            'remove_site_favicon' => ['sometimes', 'boolean'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'og_image' => ['nullable', 'image', 'max:2048'],
            'remove_og_image' => ['sometimes', 'boolean'],
            'allow_indexing' => ['sometimes', 'boolean'],
            'ga_measurement_id' => ['nullable', 'string', 'max:32', 'regex:/^G-[A-Za-z0-9]+$/'],
            'matomo_url' => ['nullable', 'url:https', 'max:255', 'required_with:matomo_site_id'],
            'matomo_site_id' => ['nullable', 'string', 'max:16', 'regex:/^\d+$/', 'required_with:matomo_url'],
            'matomo_cookieless' => ['sometimes', 'boolean'],
            'clarity_project_id' => ['nullable', 'string', 'max:32', 'regex:/^[a-z0-9]+$/i'],
            'chatwoot_url' => ['nullable', 'url:https', 'max:255', 'required_with:chatwoot_website_token'],
            'chatwoot_website_token' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9]+$/', 'required_with:chatwoot_url'],
            'bip_mode' => ['nullable', 'string', 'in:internal,external'],
            'bip_url' => ['nullable', 'string', 'max:255'],
            'bip_intro' => ['nullable', 'string', 'max:20000'],
            'bip_editor_name' => ['nullable', 'string', 'max:120'],
            'bip_editor_email' => ['nullable', 'email', 'max:255'],
            'bip_gov_url' => ['nullable', 'string', 'max:255'],
            'show_topbar_bip' => ['sometimes', 'boolean'],
            'show_topbar_social' => ['sometimes', 'boolean'],
            'infobar_show_date' => ['sometimes', 'boolean'],
            'infobar_show_nameday' => ['sometimes', 'boolean'],
            'office_show_account' => ['sometimes', 'boolean'],
            'office_show_search' => ['sometimes', 'boolean'],
            'homepage_banner_text' => ['nullable', 'string', 'max:1000'],
            'homepage_banner_link_label' => ['nullable', 'string', 'max:100'],
            'homepage_banner_link_url' => ['nullable', 'string', 'max:255'],
            'homepage_banner_visible_from' => ['nullable', 'date'],
            'homepage_banner_visible_until' => ['nullable', 'date', 'after_or_equal:homepage_banner_visible_from'],
            'krs_number' => ['nullable', 'string', 'max:50'],
            'nip_number' => ['nullable', 'string', 'max:50'],
            'regon_number' => ['nullable', 'string', 'max:50'],
            'accessibility_entity_name' => ['nullable', 'string', 'max:255'],
            'accessibility_status' => ['nullable', Rule::in(array_keys(SiteSetting::ACCESSIBILITY_STATUSES))],
            'accessibility_status_note' => ['nullable', 'string', 'max:5000'],
            'accessibility_page_published_at' => ['nullable', 'date'],
            'accessibility_page_updated_at' => ['nullable', 'date'],
            'accessibility_declaration_date' => ['nullable', 'date'],
            'accessibility_review_method' => ['nullable', Rule::in(array_keys(SiteSetting::ACCESSIBILITY_REVIEW_METHODS))],
            'accessibility_contact_name' => ['nullable', 'string', 'max:255'],
            'accessibility_contact_email' => ['nullable', 'email', 'max:255'],
            'accessibility_contact_phone' => ['nullable', 'string', 'max:50'],
            'accessibility_architectural' => ['nullable', 'string', 'max:5000'],
            'projects_intro' => ['nullable', 'string', 'max:5000'],
            'metka_mode' => ['sometimes', Rule::in(['off', 'all', 'types'])],
            'metka_types' => ['nullable', 'array'],
            'metka_types.*' => ['string', Rule::in([...array_keys(\App\Models\Page::types()), \App\Models\Project::METKA_TYPE])],
            'metka_entity' => ['nullable', 'string', 'max:255'],
            'metka_show_entity' => ['sometimes', 'boolean'],
            'metka_shared_accounts' => ['nullable', 'string', 'max:2000'],
            'ai_enabled' => ['sometimes', 'boolean'],
            'menu_highlight_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'ai_api_key' => ['nullable', 'string', 'max:500'],
            'ai_model' => ['nullable', Rule::in(array_keys(SiteSetting::AI_MODELS))],
            'materials_intro' => ['nullable', 'string', 'max:5000'],
            'materials_notice' => ['nullable', 'string', 'max:5000'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_account_tax_number' => ['nullable', 'string', 'max:50'],
            'support_intro' => ['nullable', 'string', 'max:5000'],
            'donation_amounts' => ['nullable', 'string', 'max:100', 'regex:/^[0-9\s,;]*$/'],
            'donation_intro' => ['nullable', 'string', 'max:2000'],
            'donation_headline' => ['nullable', 'string', 'max:160'],
            'donation_impacts' => ['nullable', 'string', 'max:1500'],
            'donation_use_note' => ['nullable', 'string', 'max:1500'],
            'donation_reports_url' => ['nullable', 'string', 'max:255'],
            'support_quick_transfer_url' => ['nullable', 'string', 'max:255'],
            'support_buycoffee_url' => ['nullable', 'string', 'max:255'],
            'support_wplacam_url' => ['nullable', 'string', 'max:255'],
            'support_method4_title' => ['nullable', 'string', 'max:255'],
            'support_method4_text' => ['nullable', 'string', 'max:500'],
            'support_method4_cta_label' => ['nullable', 'string', 'max:100'],
            'support_show_partners' => ['sometimes', 'boolean'],
            'support_testimonial_quote' => ['nullable', 'string', 'max:500'],
            'support_testimonial_author' => ['nullable', 'string', 'max:120'],
            'support_testimonial_role' => ['nullable', 'string', 'max:120'],
            'support_fundraiser_title' => ['nullable', 'string', 'max:160'],
            'support_fundraiser_text' => ['nullable', 'string', 'max:500'],
            'support_fundraiser_goal' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'support_fundraiser_raised' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'support_fundraiser_url' => ['nullable', 'string', 'max:255'],
            'support_fundraiser_cta_label' => ['nullable', 'string', 'max:60'],
            'support_image' => ['nullable', 'image', 'max:4096'],
            'remove_support_image' => ['sometimes', 'boolean'],
            'header_partners' => ['nullable', 'array', 'max:6'],
            'header_partners.*' => ['image', 'max:2048'],
            'remove_header_partners' => ['nullable', 'array'],
            'remove_header_partners.*' => ['integer'],
            'header_partners_alt' => ['nullable', 'array'],
            'header_partners_alt.*' => ['nullable', 'string', 'max:255'],
            'support_gallery' => ['nullable', 'array'],
            'support_gallery.*' => ['image', 'max:4096'],
            'remove_support_gallery' => ['nullable', 'array'],
            'remove_support_gallery.*' => ['integer'],
            'news_layout' => ['nullable', 'in:grid,list,cards'],
            'projects_layout' => ['nullable', 'in:list,tiles'],
            'project_sections_nav' => ['nullable', 'in:tabs,sidebar'],
            'paid_activity_info' => ['nullable', 'string', 'max:3000'],
            'paid_info_page_id' => ['nullable', 'integer', 'exists:pages,id'],
            'show_print_button' => ['sometimes', 'boolean'],
            'force_panel_nav' => ['sometimes', 'boolean'],
            'bip_show_reports' => ['sometimes', 'boolean'],
            'join_us_texts' => ['nullable', 'array'],
            'join_us_texts.*' => ['nullable', 'string', 'max:600'],
            'home_search_enabled' => ['sometimes', 'boolean'],
            'projects_terms_enabled' => ['sometimes', 'boolean'],
            'projects_extras_enabled' => ['sometimes', 'boolean'],
            'portals_enabled' => ['sometimes', 'boolean'],
            'projects_subprojects_enabled' => ['sometimes', 'boolean'],
            'projects_stages_enabled' => ['sometimes', 'boolean'],
            'projects_team_funding_enabled' => ['sometimes', 'boolean'],
            'wide_mission_social_1' => ['nullable', Rule::in(array_keys(SiteSetting::SOCIAL_KEYS))],
            'wide_mission_social_2' => ['nullable', Rule::in(array_keys(SiteSetting::SOCIAL_KEYS))],
            'wide_mission_social_3' => ['nullable', Rule::in(array_keys(SiteSetting::SOCIAL_KEYS))],
            'wide_mission_layout' => ['nullable', Rule::in(array_keys(SiteSetting::WIDE_MISSION_LAYOUTS))],
            'wide_mission_cta_label' => ['nullable', 'string', 'max:80'],
            'wide_mission_cta_url' => ['nullable', 'string', 'max:255'],
            'wide_mission_cta_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'wide_mission_cta2_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'wide_mission_cta2_label' => ['nullable', 'string', 'max:80', 'required_with:wide_mission_cta2_url'],
            'wide_mission_cta2_url' => ['nullable', 'string', 'max:255', 'required_with:wide_mission_cta2_label'],
            'wide_mission_show_mission' => ['sometimes', 'boolean'],
            'wide_mission_highlight_account' => ['sometimes', 'boolean'],
            'wide_mission_nav_align' => ['nullable', 'in:left,center'],
            'wide_mission_search_in_nav' => ['sometimes', 'boolean'],
            'hero_mission_slide' => ['sometimes', 'boolean'],
            'hero_single' => ['sometimes', 'boolean'],
            'quick_actions_panel_negative' => ['sometimes', 'boolean'],
            'wide_mission_sidebar' => ['sometimes', 'boolean'],
            'wide_mission_sidebar_style' => ['nullable', 'in:mission,colored,cards'],
            'wide_mission_nav_style' => ['nullable', 'in:brand_bar,icons_white,pills'],
            'volunteer_layout' => ['nullable', 'in:grid,list'],
            'news_default_image' => ['nullable', 'image', 'max:4096'],
            'remove_news_default_image' => ['sometimes', 'boolean'],
            'bip_logo' => ['nullable', 'image', 'max:2048'],
            'remove_bip_logo' => ['sometimes', 'boolean'],
            'support_hero_badge' => ['nullable', 'string', 'max:100'],
            'support_hero_title' => ['nullable', 'string', 'max:255'],
            'support_hero_subtitle' => ['nullable', 'string', 'max:500'],
            'support_hero_cta_label' => ['nullable', 'string', 'max:100'],
            'support_benefits_title' => ['nullable', 'string', 'max:255'],
            'support_benefits_subtitle' => ['nullable', 'string', 'max:500'],
            'support_benefit1_icon' => ['nullable', 'string', 'max:100'],
            'support_steps_hidden' => ['nullable', 'boolean'],
            'support_steps_title' => ['nullable', 'string', 'max:255'],
            'support_steps_subtitle' => ['nullable', 'string', 'max:500'],
            'support_step1_title' => ['nullable', 'string', 'max:255'],
            'support_step1_text' => ['nullable', 'string', 'max:500'],
            'support_step2_title' => ['nullable', 'string', 'max:255'],
            'support_step2_text' => ['nullable', 'string', 'max:500'],
            'support_step3_title' => ['nullable', 'string', 'max:255'],
            'support_step3_text' => ['nullable', 'string', 'max:500'],
            'support_benefit1_title' => ['nullable', 'string', 'max:255'],
            'support_benefit1_text' => ['nullable', 'string', 'max:500'],
            'support_benefit2_icon' => ['nullable', 'string', 'max:100'],
            'support_benefit2_title' => ['nullable', 'string', 'max:255'],
            'support_benefit2_text' => ['nullable', 'string', 'max:500'],
            'support_benefit3_icon' => ['nullable', 'string', 'max:100'],
            'support_benefit3_title' => ['nullable', 'string', 'max:255'],
            'support_benefit3_text' => ['nullable', 'string', 'max:500'],
            'support_methods_title' => ['nullable', 'string', 'max:255'],
            'support_method1_title' => ['nullable', 'string', 'max:255'],
            'support_method1_account_label' => ['nullable', 'string', 'max:100'],
            'support_method1_tax_label' => ['nullable', 'string', 'max:100'],
            'support_method1_transfer_label' => ['nullable', 'string', 'max:100'],
            'support_transfer_title' => ['nullable', 'string', 'max:255'],
            'support_method2_title' => ['nullable', 'string', 'max:255'],
            'support_method2_text' => ['nullable', 'string', 'max:500'],
            'support_method2_cta_label' => ['nullable', 'string', 'max:100'],
            'support_method3_title' => ['nullable', 'string', 'max:255'],
            'support_method3_text' => ['nullable', 'string', 'max:500'],
            'support_method3_cta_label' => ['nullable', 'string', 'max:100'],
            'support_outro_title' => ['nullable', 'string', 'max:255'],
            'support_outro_subtitle' => ['nullable', 'string', 'max:500'],
            'support_faq' => ['nullable', 'string', 'max:4000'],
            'enabled_modules' => ['sometimes', 'array'],
            'enabled_modules.*' => ['string', Rule::in(array_keys(SiteSetting::MODULES))],
            'section_order_json' => ['sometimes', 'nullable', 'string'],
            'homepage_sections_enabled' => ['sometimes', 'array'],
            'homepage_sections_enabled.*' => ['string'],
            'events_home_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'site_template' => [
                'nullable',
                Rule::in(array_keys(SiteSetting::SITE_TEMPLATES)),
                // Wartość już zapisana pozostaje dozwolona, choćby została zablokowana
                // później — inaczej samo zapisanie reszty ustawień by się wywalało.
                Rule::notIn(array_diff(SiteSetting::current()->blocked_options['site_templates'] ?? [], [SiteSetting::current()->site_template])),
                // Szablony płatne (config/editions.php) — ta sama zasada: zapisany zostaje.
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value !== SiteSetting::current()->site_template && ! \App\Support\Edition::allowsTemplate((string) $value)) {
                        $fail('Ten szablon jest dostępny w wersji płatnej SektorCMS.');
                    }
                },
            ],
            // Dedykowany wygląd podstrony Podcasty (pusty = jak cała witryna).
            'podcasts_template'                => ['nullable', Rule::in(array_keys(SiteSetting::SITE_TEMPLATES))],
            'is_cta_label'                     => ['nullable', 'string', 'max:60'],
            'is_cta_url'                       => ['nullable', 'string', 'max:255'],
            'parent_link_label'                => ['nullable', 'string', 'max:80'],
            'parent_link_url'                  => ['nullable', 'string', 'max:255'],
            'courses_registration_enabled'     => ['sometimes', 'boolean'],
            'theme_variant'                    => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(SiteSetting::THEME_VARIANTS))],
            'services_tabs'                    => ['nullable', 'string', 'max:2000'],
            'services_all_label'               => ['nullable', 'string', 'max:80'],
            'services_all_url'                 => ['nullable', 'string', 'max:255'],
            'municipality_shortcuts_slug'      => ['nullable', 'string', 'max:255'],
            'municipality_carousel_title'      => ['nullable', 'string', 'max:255'],
            'municipality_weather_lat'         => ['nullable', 'numeric', 'between:-90,90'],
            'municipality_weather_lon'         => ['nullable', 'numeric', 'between:-180,180'],
            'municipality_show_google_translate' => ['sometimes', 'boolean'],
            'federation_colorful_nav' => ['sometimes', 'boolean'],
            'federation_colorful_nav_items' => ['nullable', 'array'],
            'federation_colorful_nav_items.*' => ['integer', 'between:0,3'],
            'federation_show_org_spotlight' => ['sometimes', 'boolean'],
            'federation_show_members_banner' => ['sometimes', 'boolean'],
            'federation_hero_heading' => ['nullable', 'string', 'max:255'],
            'federation_hero_intro' => ['nullable', 'string'],
            'federation_hero_tiles' => ['nullable', 'array'],
            'federation_hero_tiles.*.title' => ['nullable', 'string', 'max:100'],
            'federation_hero_tiles.*.value' => ['nullable', 'string', 'max:20'],
            'federation_hero_tiles.*.icon' => ['nullable', 'string', 'max:60'],
            'federation_hero_tiles.*.color' => ['nullable', 'integer', 'between:1,4'],
            'federation_hero_tiles.*.wide' => ['sometimes', 'boolean'],
            'federation_join_benefits' => ['nullable', 'array'],
            'federation_join_benefits.*.title' => ['nullable', 'string', 'max:100'],
            'federation_join_benefits.*.text' => ['nullable', 'string', 'max:255'],
            'federation_join_benefits.*.icon' => ['nullable', 'string', 'max:60'],
            'ngo_3_stats' => ['nullable', 'array'],
            'ngo_3_stats.*.value' => ['nullable', 'string', 'max:20'],
            'ngo_3_stats.*.label' => ['nullable', 'string', 'max:100'],
            'ngo_3_stats.*.icon' => ['nullable', 'string', 'max:60'],
            'vm_intro_heading' => ['nullable', 'string', 'max:255'],
            'vm_intro_text' => ['nullable', 'string'],
            'vm_intro_buttons' => ['nullable', 'array', 'max:6'],
            'vm_intro_buttons.*.label' => ['nullable', 'string', 'max:60'],
            'vm_intro_buttons.*.url' => ['nullable', 'string', 'max:255', 'not_regex:/^\s*(javascript|data):/i'],
            'vm_knowledge_page_id' => ['nullable', 'integer', Rule::exists('pages', 'id')],
            'vm_newsletter_text' => ['nullable', 'string', 'max:500'],
            'vm_header_badge_alt' => ['nullable', 'string', 'max:255'],
            'vm_footer_note' => ['nullable', 'string', 'max:1000'],
            'vm_header_badge' => ['nullable', 'image', 'max:2048'],
            'vm_knowledge_image' => ['nullable', 'image', 'max:4096'],
        ];

        // Szablon FEER ma stały nagłówek: układu nie wybiera się w panelu, więc go nie walidujemy ani nie zmieniamy
        // (ukryte pole niosło „classic”, które bywa zablokowane w opcjach instalacji — wtedy zapis sekcji padał).
        $fixedHeader = SiteSetting::current()->hasFixedHeader();
        if ($fixedHeader) {
            unset($rules['header_layout']);
        }

        // Profile social (Media i BIP): reguły z SiteSetting::SOCIAL_KEYS, „@nazwa” i adres bez https:// zamieniamy na pełny adres.
        foreach (array_keys(SiteSetting::SOCIAL_KEYS) as $socialKey) {
            $rules[$socialKey.'_url'] = ['nullable', 'string', 'max:255', 'regex:~^https://[^\s/]+\.[^\s]+$~i'];
            if ($request->has($socialKey.'_url')) {
                $request->merge([$socialKey.'_url' => SiteSetting::normalizeSocialUrl($socialKey, $request->input($socialKey.'_url'))]);
            }
        }

        if ($only !== null) {
            $rules = array_filter($rules, fn ($key) => in_array(Str::before($key, '.'), $only, true), ARRAY_FILTER_USE_KEY);
        }

        $data = $request->validate($rules, array_merge(array_combine(
            array_map(fn ($k) => $k.'_url.regex', array_keys(SiteSetting::SOCIAL_KEYS)),
            array_map(fn ($m) => 'Wpisz adres profilu ('.$m['label'].') zaczynający się od https:// albo nazwę konta.', SiteSetting::SOCIAL_KEYS),
        ), [
            'header_options.icons.*.url.required' => 'Podaj adres ikony albo usuń pusty wiersz.',
            'header_options.icons.*.url.regex' => 'Adres ikony: pełny (https://…), mailto:adres albo ścieżka na tej stronie (/…).',
            'header_options.icons.max' => 'Najwyżej '.SiteSetting::FEER_ICONS_MAX.' ikon.',
            'site_icon.image' => 'Ikona strony: plik PNG, JPG albo WebP.',
            'site_icon.mimes' => 'Ikona strony: plik PNG, JPG albo WebP.',
            'site_icon.dimensions' => 'Ikona strony musi być kwadratem o boku co najmniej '.\App\Support\SiteIcon::MIN_SIZE.' px.',
            'site_icon.max' => 'Ikona strony może mieć najwyżej 4 MB.',
            'site_favicon.extensions' => 'Wgraj plik z rozszerzeniem .ico.',
            'site_favicon.mimes' => 'Wgraj plik z rozszerzeniem .ico.',
            'site_favicon.max' => 'Plik favicon.ico może mieć najwyżej 512 KB.',
        ]));
        if ($fixedHeader) {
            unset($data['header_layout']);
        }
        // Ikona strony to pliki w bibliotece mediów, nie kolumny: zapisuje je syncSingleImage() po zapisie ustawień.
        unset($data['site_icon'], $data['remove_site_icon'], $data['site_favicon'], $data['remove_site_favicon']);

        $data['allow_indexing'] = $request->boolean('allow_indexing');
        $data['logo_only'] = $request->boolean('logo_only');
        $data['maintenance_mode'] = $request->boolean('maintenance_mode');
        $data['under_construction'] = $request->boolean('under_construction');
        $data['mourning_mode'] = $request->boolean('mourning_mode');
        $data['notice_enabled'] = $request->boolean('notice_enabled');
        $data['notice_on_home'] = $request->boolean('notice_on_home');
        $data['notice_on_contact'] = $request->boolean('notice_on_contact');
        $data['notice_style'] = $data['notice_style'] ?? 'info';
        $data['municipality_show_google_translate'] = $request->boolean('municipality_show_google_translate');
        $data['federation_colorful_nav'] = $request->boolean('federation_colorful_nav');
        $data['federation_colorful_nav_items'] = $request->input('federation_colorful_nav_items') ?: null;
        $data['federation_show_org_spotlight'] = $request->boolean('federation_show_org_spotlight');
        $data['federation_show_members_banner'] = $request->boolean('federation_show_members_banner');
        $data['site_url'] = filled($data['site_url'] ?? null) ? rtrim($data['site_url'], '/') : null;
        $data['microsoft_login_enabled'] = $request->boolean('microsoft_login_enabled');
        $data['microsoft_only_login'] = $request->boolean('microsoft_only_login');
        $data['google_login_enabled'] = $request->boolean('google_login_enabled');
        $data['member_login_enabled'] = $request->boolean('member_login_enabled');
        $data['two_factor_required_admins'] = $request->boolean('two_factor_required_admins');
        // '' (nierozstrzygnięte w selekcie) = dziedzicz z .env — patrz SiteSetting::przelewy24Config().
        $data['przelewy24_sandbox'] = $request->filled('przelewy24_sandbox') ? $request->boolean('przelewy24_sandbox') : null;

        // Puste pole sekretu = zostaw zapisany (nie renderujemy go w formularzu).
        if (blank($data['microsoft_client_secret'] ?? null)) {
            unset($data['microsoft_client_secret']);
        }
        if (blank($data['google_client_secret'] ?? null)) {
            unset($data['google_client_secret']);
        }
        // Puste pole klucza Yubico = zostaw zapisane (analogicznie do sekretu Microsoft).
        if (blank($data['yubico_secret_key'] ?? null)) {
            unset($data['yubico_secret_key']);
        }
        // Puste hasło SMTP = zostaw zapisane (analogicznie do sekretu Microsoft).
        if (blank($data['mail_password'] ?? null)) {
            unset($data['mail_password']);
        }
        // Puste pola CRC/API key Przelewy24 = zostaw zapisane (analogicznie do sekretu Microsoft).
        // Pusty klucz CleanTalk = zostaw zapisany (jak hasło SMTP).
        if (blank($data['cleantalk_access_key'] ?? null)) {
            unset($data['cleantalk_access_key']);
        }
        $data['cleantalk_enabled'] = $request->boolean('cleantalk_enabled');
        // Metryczka stron — do czasu migracji kolumn nie ma.
        if (! Schema::hasColumn('site_settings', 'metka_mode')) {
            unset($data['metka_mode'], $data['metka_types'], $data['metka_entity'], $data['metka_shared_accounts']);
        } elseif ($request->has('metka_types')) {
            $data['metka_types'] = array_values(array_filter((array) $request->input('metka_types')));
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('site_settings', 'menu_highlight_color')) {
            $data['menu_highlight_color'] = blank($data['menu_highlight_color'] ?? null) ? null : $data['menu_highlight_color'];
        } else {
            unset($data['menu_highlight_color']);
        }
        // Asystent AI: do czasu migracji kolumn nie ma; pusty klucz = zostaw zapisany.
        if (! Schema::hasColumn('site_settings', 'ai_enabled')) {
            unset($data['ai_enabled'], $data['ai_api_key'], $data['ai_model']);
        } else {
            if ($request->has('ai_enabled')) {
                $data['ai_enabled'] = $request->boolean('ai_enabled');
            }
            if (blank($data['ai_api_key'] ?? null)) {
                unset($data['ai_api_key']);
            }
        }
        if (! Schema::hasColumn('site_settings', 'hero_single')) {
            unset($data['hero_single']);
        } elseif ($request->has('hero_single')) {
            $data['hero_single'] = $request->boolean('hero_single');
        }
        if (! Schema::hasColumn('site_settings', 'metka_show_entity')) {
            unset($data['metka_show_entity']);
        } elseif ($request->has('metka_show_entity')) {
            $data['metka_show_entity'] = $request->boolean('metka_show_entity');
        }
        // Logowanie: klucze dostępu i SSO (OIDC). Do czasu migracji kolumn nie ma — pomijamy.
        if (Schema::hasColumn('site_settings', 'sso_enabled')) {
            foreach (['passkey_login_enabled', 'sso_enabled', 'sso_only_login'] as $flag) {
                if ($request->has($flag)) {
                    $data[$flag] = $request->boolean($flag);
                }
            }
            if (blank($data['sso_client_secret'] ?? null)) {
                unset($data['sso_client_secret']); // pusty sekret = zostaw zapisany
            }
        } else {
            unset($data['passkey_login_enabled'], $data['sso_enabled'], $data['sso_only_login'], $data['sso_name'], $data['sso_issuer'], $data['sso_client_id'], $data['sso_client_secret'], $data['sso_scopes']);
        }
        // Pusty token SZO = zostaw zapisany (jak sekret Microsoft).
        if (blank($data['szo_token'] ?? null)) {
            unset($data['szo_token']);
        }
        $data['szo_enabled'] = $request->boolean('szo_enabled');
        if (blank($data['szo_timeout'] ?? null)) {
            $data['szo_timeout'] = null;
        }
        if (blank($data['przelewy24_crc'] ?? null)) {
            unset($data['przelewy24_crc']);
        }
        if (blank($data['przelewy24_api_key'] ?? null)) {
            unset($data['przelewy24_api_key']);
        }
        if (blank($data['unsplash_access_key'] ?? null)) {
            unset($data['unsplash_access_key']);
        }
        $data['mail_encryption'] = filled($data['mail_encryption'] ?? null) ? $data['mail_encryption'] : null;
        // Pusty sekret Graph = zostaw zapisany (jak hasło SMTP).
        if (blank($data['msgraph_client_secret'] ?? null)) {
            unset($data['msgraph_client_secret']);
        }
        $data['msgraph_save_to_sent'] = $request->boolean('msgraph_save_to_sent');
        $data['wide_mission_nav_hover_white'] = $request->boolean('wide_mission_nav_hover_white');
        $data['wide_mission_nav_active_white'] = $request->boolean('wide_mission_nav_active_white');
        $data['wide_mission_nav_icons_white'] = $request->boolean('wide_mission_nav_icons_white');
        $data['show_topbar_bip'] = $request->boolean('show_topbar_bip');
        $data['show_topbar_social'] = $request->boolean('show_topbar_social');
        $data['infobar_show_date'] = $request->boolean('infobar_show_date');
        $data['infobar_show_nameday'] = $request->boolean('infobar_show_nameday');
        $data['office_show_account'] = $request->boolean('office_show_account');
        $data['office_show_search'] = $request->boolean('office_show_search');
        $data['contact_show_form'] = $request->boolean('contact_show_form');
        $data['contact_show_bank_accounts'] = $request->boolean('contact_show_bank_accounts');
        $data['contact_show_coordinators'] = $request->boolean('contact_show_coordinators');
        $data['support_show_partners'] = $request->boolean('support_show_partners');
        $data['support_steps_hidden'] = $request->boolean('support_steps_hidden');
        $data['cookie_banner_enabled'] = $request->boolean('cookie_banner_enabled');
        $data['matomo_cookieless'] = $request->boolean('matomo_cookieless');
        // Poza domeną feer.org.pl kredyt CMS w stopce nie może zostać ukryty
        // (niezależnie od tego, co przyszło w żądaniu).
        $data['show_cms_credit'] = str_contains($request->getHost(), 'feer.org.pl')
            ? $request->boolean('show_cms_credit')
            : true;

        // Stopka (Ustawienia → Ogólne → Stopka): zapisywana tylko, gdy jej pola przyszły w żądaniu (zapis innej sekcji jej nie zeruje).
        if ($request->has('footer_options')) {
            $data['footer_options'] = SiteSetting::normalizeFooterOptions((array) $request->input('footer_options'));
        } else {
            unset($data['footer_options']);
        }
        // Prawa strona nagłówka FEER (Ustawienia → Nagłówek): tak samo — tylko gdy pola przyszły w żądaniu.
        if ($request->has('header_options')) {
            $data['header_options'] = SiteSetting::normalizeHeaderOptions((array) $request->input('header_options'));
        } else {
            unset($data['header_options']);
        }

        $data['disabled_modules'] = $request->has('enabled_modules')
            ? array_values(array_diff(array_keys(SiteSetting::MODULES), $request->input('enabled_modules')))
            : (SiteSetting::current()->disabled_modules ?? []);

        // Ustawienia → Moduły → „Typy treści i układy": przełączniki dostępności opcji.
        // Znacznik blocked_options_form odróżnia „wszystko wyłączone" od braku sekcji w żądaniu.
        if ($request->boolean('blocked_options_form')) {
            $data['blocked_options'] = $this->blockedOptionsFromRequest($request);
        }

        $orderedKeys = json_decode($request->input('section_order_json', '[]'), true) ?? [];
        $defined = array_keys(SiteSetting::HOMEPAGE_SECTIONS);
        $valid = array_values(array_intersect($orderedKeys, $defined));
        $data['homepage_section_order'] = array_values(array_unique(array_merge($valid, $defined)));
        // Pole kolejności jest zawsze w formularzu; brak zaznaczenia sekcji = sekcja wyłączona.
        $data['homepage_sections_hidden'] = $request->has('section_order_json')
            ? (array_values(array_diff($defined, (array) $request->input('homepage_sections_enabled', []))) ?: null)
            : (SiteSetting::current()->homepage_sections_hidden ?: null);

        $settings = SiteSetting::current();

        if (($data['header_layout'] ?? $settings->header_layout) === 'wide_mission' && $settings->header_layout !== 'wide_mission') {
            if ($request->input('wide_activation_code') !== $settings->wide_code) {
                return back()
                    ->withErrors(['wide_activation_code' => 'Nieprawidłowy kod aktywacyjny stylu Wide.'])
                    ->withInput();
            }
        }

        $skipContrast = (bool) (array_key_exists('brand_skip_contrast', $data) || $only === null
            ? ($data['brand_skip_contrast'] ?? false)
            : $settings->brand_skip_contrast);

        $brandColorInput = $data['brand_color'] ?? $settings->brand_color;
        $data['brand_color'] = $skipContrast
            ? $brandColorInput
            : $settings->contrastSafeColor($brandColorInput);

        // Dodatkowe kolory marki: puste = null, w przeciwnym razie kontrast AA na białym.
        foreach (['brand_color_2', 'brand_color_3', 'brand_color_4'] as $key) {
            $data[$key] = filled($data[$key] ?? null)
                ? ($skipContrast ? $data[$key] : $settings->contrastSafeColor($data[$key]))
                : null;
        }

        $skipNgoContrast = $skipContrast || (bool) ($data['ngo_skip_contrast'] ?? false);

        // Kolor NGO także pilnujemy pod kątem kontrastu (używany jak text-brand na białym).
        $data['ngo_color'] = filled($data['ngo_color'] ?? null)
            ? ($skipNgoContrast ? $data['ngo_color'] : $settings->contrastSafeColor($data['ngo_color']))
            : null;

        // Kolor sekcji wydarzeń na stronie głównej: pusty = kolor marki.
        $data['events_home_color'] = filled($data['events_home_color'] ?? null)
            ? ($skipContrast ? $data['events_home_color'] : $settings->contrastSafeColor($data['events_home_color']))
            : null;

        // Kolory submarek: odrzucamy puste wiersze i pilnujemy kontrastu każdego koloru.
        $data['sub_brands'] = collect($request->input('sub_brands', []))
            ->map(fn ($s) => [
                'name' => trim((string) ($s['name'] ?? '')),
                'color' => trim((string) ($s['color'] ?? '')),
            ])
            ->filter(fn ($s) => $s['name'] !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $s['color']))
            ->map(fn ($s) => [
                'name' => $s['name'],
                'color' => $skipContrast ? $s['color'] : $settings->contrastSafeColor($s['color']),
            ])
            ->values()
            ->all() ?: null;

        // Kafelki hero (szablon "federation"): odrzucamy wiersze bez tytułu.
        $data['federation_hero_tiles'] = collect($request->input('federation_hero_tiles', []))
            ->map(fn ($t) => [
                'title' => trim((string) ($t['title'] ?? '')),
                'value' => filled($t['value'] ?? null) ? trim((string) $t['value']) : null,
                'icon' => filled($t['icon'] ?? null) ? trim((string) $t['icon']) : null,
                'color' => (int) ($t['color'] ?? 1),
                'wide' => filled($t['wide'] ?? null) && $t['wide'] !== '0',
            ])
            ->filter(fn ($t) => $t['title'] !== '')
            ->values()
            ->all() ?: null;

        // Kafelki „Dlaczego warto?" (Dołącz do nas, szablon "federation"): odrzucamy wiersze bez tytułu.
        $data['federation_join_benefits'] = collect($request->input('federation_join_benefits', []))
            ->map(fn ($b) => [
                'title' => trim((string) ($b['title'] ?? '')),
                'text' => trim((string) ($b['text'] ?? '')),
                'icon' => filled($b['icon'] ?? null) ? trim((string) $b['icon']) : 'fa-circle-check',
            ])
            ->filter(fn ($b) => $b['title'] !== '')
            ->values()
            ->all() ?: null;

        // Pasek statystyk (strona główna, szablon "ngo_3"): odrzucamy wiersze bez wartości.
        $data['ngo_3_stats'] = collect($request->input('ngo_3_stats', []))
            ->map(fn ($s) => [
                'value' => trim((string) ($s['value'] ?? '')),
                'label' => trim((string) ($s['label'] ?? '')),
                'icon' => filled($s['icon'] ?? null) ? trim((string) $s['icon']) : null,
            ])
            ->filter(fn ($s) => $s['value'] !== '')
            ->values()
            ->all() ?: null;

        // Przyciski bloku powitalnego (szablon "vm"): tylko wiersze z etykietą i adresem.
        $data['vm_intro_buttons'] = collect($request->input('vm_intro_buttons', []))
            ->map(fn ($b) => [
                'label' => trim((string) ($b['label'] ?? '')),
                'url' => trim((string) ($b['url'] ?? '')),
            ])
            ->filter(fn ($b) => $b['label'] !== '' && $b['url'] !== '')
            ->values()
            ->all() ?: null;

        unset($data['header_partners'], $data['remove_header_partners'], $data['header_partners_alt']);
        unset($data['vm_header_badge'], $data['remove_vm_header_badge'], $data['vm_knowledge_image'], $data['remove_vm_knowledge_image']);
        unset($data['logo'], $data['remove_logo'], $data['og_image'], $data['remove_og_image'], $data['support_image'], $data['remove_support_image'], $data['support_gallery'], $data['remove_support_gallery'], $data['news_default_image'], $data['remove_news_default_image'], $data['bip_logo'], $data['remove_bip_logo'], $data['enabled_modules'], $data['section_order_json'], $data['homepage_sections_enabled']);

        // Do czasu wykonania migracji (nowa kolumna) zapis ustawień nie może padać — pomijamy brakującą kolumnę.
        foreach (['support_steps_hidden', 'support_steps_title', 'support_steps_subtitle', 'support_step1_title', 'support_step1_text', 'support_step2_title', 'support_step2_text', 'support_step3_title', 'support_step3_text', 'homepage_sections_hidden', 'wide_mission_cta_color', 'wide_mission_cta2_color', 'wide_mission_cta2_label', 'wide_mission_cta2_url', 'projects_layout', 'project_sections_nav', 'projects_stages_enabled', 'projects_team_funding_enabled', 'paid_activity_info', 'paid_info_page_id', 'projects_terms_enabled', 'projects_subprojects_enabled', 'projects_extras_enabled', 'portals_enabled', 'show_print_button', 'theme_variant', 'services_tabs', 'services_all_label', 'services_all_url', 'parent_link_label', 'parent_link_url', 'is_cta_label', 'is_cta_url', 'contact_branches', 'contact_branches_title', 'courses_registration_enabled', 'clarity_project_id', 'chatwoot_url', 'chatwoot_website_token', 'under_construction', 'under_construction_message', 'mourning_mode', 'mourning_from', 'mourning_until', 'contact_options', 'footer_options', 'header_options', 'contact_phone_hours', 'notice_enabled', 'notice_title', 'notice_text', 'notice_style', 'notice_on_home', 'notice_on_contact', 'fundraising_texts', 'tiktok_url', 'mastodon_url'] as $newColumn) {
            if (! \Illuminate\Support\Facades\Schema::hasColumn('site_settings', $newColumn)) {
                unset($data[$newColumn]);
            }
        }

        if (Schema::hasColumn('site_settings', 'join_us_texts')) {
            if ($request->has('join_us_texts')) {
                $joinTexts = array_filter(array_intersect_key((array) $request->input('join_us_texts', []), SiteSetting::JOIN_US_TEXTS), fn ($v) => is_string($v) && trim($v) !== '');
                $data['join_us_texts'] = $joinTexts ?: null;
            } else {
                unset($data['join_us_texts']);
            }
        } else {
            unset($data['join_us_texts']);
        }

        if (Schema::hasColumn('site_settings', 'home_search_enabled')) {
            $data['home_search_enabled'] = $request->boolean('home_search_enabled');
        } else {
            unset($data['home_search_enabled']);
        }

        if (Schema::hasColumn('site_settings', 'bip_show_reports')) {
            $data['bip_show_reports'] = $request->boolean('bip_show_reports');
        } else {
            unset($data['bip_show_reports']);
        }

        if (Schema::hasColumn('site_settings', 'portals_enabled') && $request->has('portals_enabled')) {
            $data['portals_enabled'] = $request->boolean('portals_enabled');
        }

        if (Schema::hasColumn('site_settings', 'show_print_button')) {
            $data['show_print_button'] = $request->boolean('show_print_button');
        }

        // Boczne menu FEER na podstronach (Ustawienia → Treści): tylko gdy pole przyszło (kolumna z migracji 2026_11_26_120000).
        if (Schema::hasColumn('site_settings', 'force_panel_nav') && $request->has('force_panel_nav')) {
            $data['force_panel_nav'] = $request->boolean('force_panel_nav');
        } else {
            unset($data['force_panel_nav']);
        }

        if (Schema::hasColumn('site_settings', 'projects_terms_enabled')) {
            $data['projects_terms_enabled'] = $request->boolean('projects_terms_enabled');
            if (Schema::hasColumn('site_settings', 'projects_extras_enabled')) {
                $data['projects_extras_enabled'] = $request->boolean('projects_extras_enabled');
            }
            $data['projects_subprojects_enabled'] = $request->boolean('projects_subprojects_enabled');
            $data['paid_info_page_id'] = $data['paid_info_page_id'] ?? null;
        }

        if (Schema::hasColumn('site_settings', 'projects_stages_enabled')) {
            $data['projects_stages_enabled'] = $request->boolean('projects_stages_enabled');
            $data['projects_team_funding_enabled'] = $request->boolean('projects_team_funding_enabled');
        }

        $colorWasAdjusted = ($only === null || in_array('brand_color', $only, true))
            && ! $skipContrast && $data['brand_color'] !== $request->input('brand_color');

        if ($only !== null) {
            $data = $this->onlySectionColumns($data, $only);
        }

        $settings->update($data);

        activity('cms')
            ->causedBy(auth()->user())
            ->performedOn($settings)
            ->withProperty('label', $settings->site_name)
            ->event('settings_updated')
            ->log('SiteSetting settings_updated');

        foreach (['logo', 'og_image', 'support_image', 'news_default_image', 'bip_logo', 'vm_header_badge', 'vm_knowledge_image', 'site_icon', 'site_favicon'] as $collection) {
            $this->syncSingleImage($settings, $request, $only, $collection);
        }

        // Osobna galeria strony „Wesprzyj nas": najpierw usuwamy odznaczone
        // zdjęcia, potem dokładamy nowo wgrane (kolekcja wielozdjęciowa).
        foreach ($this->inSection($only, 'support_gallery') ? (array) $request->input('remove_support_gallery', []) : [] as $mediaId) {
            $settings->media()->where('collection_name', 'support_gallery')->where('id', (int) $mediaId)->each->delete();
        }
        foreach ($this->inSection($only, 'support_gallery') ? (array) $request->file('support_gallery', []) : [] as $file) {
            $settings->addMedia($file)->toMediaCollection('support_gallery');
        }

        // Logotypy partnerów w nagłówku „Instytucjonalnym": usunięcie zaznaczonych, opisy (alt) istniejących, nowe pliki na końcu.
        if ($this->inSection($only, 'header_partners')) {
            $partners = $settings->media()->where('collection_name', 'header_partners')->get()->keyBy('id');
            foreach ((array) $request->input('remove_header_partners', []) as $mediaId) {
                $partners->pull((int) $mediaId)?->delete();
            }
            foreach ((array) $request->input('header_partners_alt', []) as $mediaId => $alt) {
                if (($media = $partners->get((int) $mediaId)) && $media->name !== trim((string) $alt)) {
                    $media->name = trim((string) $alt);
                    $media->save();
                }
            }
            foreach ((array) $request->file('header_partners', []) as $file) {
                $settings->addMedia($file)->usingName('')->toMediaCollection('header_partners');
            }
        }

        $sectionLabel = SiteSetting::SETTINGS_TABS[$request->input('_redirect_tab')] ?? null;
        $status = ($colorWasAdjusted
            ? "Ustawienia zostały zapisane. Kolor przewodni był zbyt jasny dla kontrastu WCAG, więc został automatycznie przyciemniony do {$data['brand_color']}."
            : ($only !== null && $sectionLabel ? "Zapisano sekcję „{$sectionLabel}”." : 'Ustawienia zostały zapisane.'));

        $redirectTab = $request->input('_redirect_tab');
        $redirectTab = in_array($redirectTab, array_keys(SiteSetting::SETTINGS_TABS), true)
            ? $redirectTab
            : 'general';

        // Otwarta karta sekcji (pasek kart w admin/partials/section-cards) — po zapisie wracamy do tej samej karty.
        $redirectCard = (string) $request->input('_redirect_card', '');
        $redirectParams = ['tab' => $redirectTab] + (preg_match('/^[a-z0-9-]{1,40}$/', $redirectCard) ? ['karta' => $redirectCard] : []);

        return redirect()->route('admin.ustawienia.edit', $redirectParams)->with('status', $status);
    }

    /**
     * Nazwy pól aktywnej sekcji (bez nawiasów tablic: sub_brands[0][name] → sub_brands)
     * albo null, gdy formularz zapisuje wszystko naraz.
     *
     * @return array<int, string>|null
     */
    private function sectionFields(Request $request): ?array
    {
        if (! $request->has('_section_fields')) {
            return null;
        }

        return collect((array) $request->input('_section_fields'))
            ->map(fn ($name) => Str::before((string) $name, '['))
            ->filter(fn ($name) => $name !== '' && ! str_starts_with($name, '_'))
            ->unique()
            ->values()
            ->all();
    }

    /** Pojedynczy obraz ustawień (logo, OG…): nowy plik albo usunięcie — tylko gdy pole jest w zapisywanej sekcji. */
    private function syncSingleImage(SiteSetting $settings, Request $request, ?array $only, string $collection): void
    {
        if (! $this->inSection($only, $collection)) {
            return;
        }
        if ($request->hasFile($collection)) {
            $settings->addMediaFromRequest($collection)->toMediaCollection($collection);
        } elseif ($request->boolean('remove_'.$collection)) {
            $settings->clearMediaCollection($collection);
        }
    }

    private function inSection(?array $only, string $field): bool
    {
        return $only === null || in_array($field, $only, true);
    }

    /**
     * Zostawia w danych tylko kolumny z zapisywanej sekcji — wraz z kolumnami
     * wyliczanymi z jej pól (np. lista modułów → disabled_modules).
     */
    private function onlySectionColumns(array $data, array $only): array
    {
        $derived = [
            'enabled_modules' => ['disabled_modules'],
            'section_order_json' => ['homepage_section_order', 'homepage_sections_hidden'],
            'homepage_sections_enabled' => ['homepage_section_order', 'homepage_sections_hidden'],
            'blocked_options_form' => ['blocked_options'],
        ];

        $allowed = $only;
        foreach ($derived as $field => $columns) {
            if (in_array($field, $only, true)) {
                $allowed = array_merge($allowed, $columns);
            }
        }

        return array_intersect_key($data, array_flip($allowed));
    }

    /**
     * Zmienia prefix URL panelu admina (ADMIN_PREFIX w .env).
     * Po zapisie przekierowuje do nowego adresu, bo stary przestaje działać.
     */
    public function updateAdminPrefix(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'admin_prefix' => ['required', 'string', 'min:3', 'max:60', 'regex:/^[a-z0-9][a-z0-9\-_]*[a-z0-9]$/'],
        ], [
            'admin_prefix.regex' => 'Prefix może zawierać tylko małe litery, cyfry, myślniki i podkreślenia. Musi zaczynać się i kończyć literą lub cyfrą.',
            'admin_prefix.min' => 'Prefix musi mieć co najmniej 3 znaki.',
        ]);

        $newPrefix = $data['admin_prefix'];
        $envPath = base_path('.env');

        if (! file_exists($envPath)) {
            return back()->with('error', 'Plik .env nie istnieje — nie można zmienić prefiksu.');
        }

        $content = file_get_contents($envPath);

        if (preg_match('/^ADMIN_PREFIX=.*/m', $content)) {
            $content = preg_replace('/^ADMIN_PREFIX=.*/m', "ADMIN_PREFIX={$newPrefix}", $content);
        } else {
            $content = rtrim($content)."\nADMIN_PREFIX={$newPrefix}\n";
        }

        file_put_contents($envPath, $content);

        Artisan::call('config:clear');

        $newUrl = url("/{$newPrefix}/ustawienia").'?tab=login';

        return redirect($newUrl)->with('status', "Prefix panelu zmieniony na /{$newPrefix}. Zaktualizuj zakładki.");
    }

    /**
     * Wyślij testową wiadomość na podany adres, korzystając z aktualnie
     * zapisanej konfiguracji poczty (nadpisanej już w AppServiceProvider).
     */
    public function mailTest(Request $request)
    {
        $data = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
            'via' => ['nullable', Rule::in(['default', 'msgraph'])],
        ]);

        $settings = SiteSetting::current();
        $viaGraph = ($data['via'] ?? 'default') === 'msgraph';

        if ($viaGraph && ! $settings->msGraphConfigured()) {
            return redirect()->route('admin.ustawienia.edit', ['tab' => 'mail'])
                ->with('error', 'Microsoft Graph nie jest skonfigurowany: uzupełnij ID tenanta (nie „common”), ID aplikacji, sekret i skrzynkę nadawczą, a następnie zapisz ustawienia.');
        }

        try {
            $mailer = $viaGraph ? Mail::mailer('msgraph') : Mail::mailer();
            $mailer->raw(
                'To jest testowa wiadomość ze strony '.$settings->site_name.' '
                .($viaGraph ? '(wysłana przez Microsoft Graph). ' : '. ')
                .'Jeśli ją widzisz, konfiguracja poczty działa poprawnie.',
                fn ($message) => $message->to($data['test_email'])->subject('Test konfiguracji poczty'.($viaGraph ? ' (Microsoft Graph)' : ''))
            );
        } catch (\Throwable $e) {
            return redirect()->route('admin.ustawienia.edit', ['tab' => 'mail'])
                ->with('error', 'Nie udało się wysłać wiadomości testowej: '.$e->getMessage());
        }

        return redirect()->route('admin.ustawienia.edit', ['tab' => 'mail'])
            ->with('status', 'Wysłano wiadomość testową'.($viaGraph ? ' przez Microsoft Graph' : '').' na adres '.$data['test_email'].'.');
    }

    /** Sprawdza klucz CleanTalk (wiadomość testowa, którą usługa zawsze ocenia jako spam). */
    public function cleantalkCheck(Request $request)
    {
        $data = $request->validate(['key' => ['nullable', 'string', 'max:255']]);
        $key = filled($data['key'] ?? null) ? $data['key'] : (string) config('cleantalk.apikey');

        return response()->json(\App\Support\CleanTalkGuard::diagnose($key));
    }

    /**
     * Sprawdza połączenie z SZO: adres, token i uprawnienie do listy formularzy
     * (GET /api/v1/forms.php). Puste pola uzupełniane są zapisaną konfiguracją,
     * więc można testować dane jeszcze niezapisane.
     */
    public function szoCheck(Request $request)
    {
        $data = $request->validate([
            'url' => ['nullable', 'string', 'max:255'],
            'token' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json(\App\Services\SzoClient::diagnose(
            filled($data['url'] ?? null) ? $data['url'] : (string) config('szo.url'),
            filled($data['token'] ?? null) ? $data['token'] : (string) config('szo.token'),
        ));
    }

    /** Autokonfigurator poczty: rozpoznaje dostawcę po adresie e-mail i zwraca podpowiedź ustawień (JSON). */
    public function mailDetect(Request $request, \App\Services\MailProviderDetector $detector)
    {
        // Walidacja ręczna: odpowiedź zawsze jest JSON-em 422 (zwykłe validate()
        // przy braku nagłówka Accept zwróciłoby przekierowanie HTML, którego
        // skrypt kreatora nie umie odczytać).
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), ['email' => ['required', 'email', 'max:255']], [
            'email.required' => 'Wpisz adres e-mail skrzynki nadawczej.',
            'email.email' => 'Wpisz poprawny adres e-mail.',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
        }

        return response()->json($detector->detect($request->input('email')));
    }

    /**
     * Sprawdza połączenie z Microsoft Graph (token + uprawnienie Mail.Send)
     * bez wysyłania wiadomości. Puste pola formularza uzupełniane są zapisaną
     * konfiguracją, więc można sprawdzić dane jeszcze niezapisane.
     */
    public function mailGraphCheck(Request $request)
    {
        $data = $request->validate([
            'tenant_id' => ['nullable', 'string', 'max:100'],
            'client_id' => ['nullable', 'string', 'max:100'],
            'client_secret' => ['nullable', 'string', 'max:1000'],
            'sender' => ['nullable', 'string', 'max:255'],
        ]);

        $saved = SiteSetting::current()->msGraphConfig();
        $config = [];
        foreach (['tenant_id', 'client_id', 'client_secret', 'sender'] as $key) {
            $config[$key] = filled($data[$key] ?? null) ? $data[$key] : ($saved[$key] ?? null);
        }

        return response()->json(\App\Mail\Transport\MicrosoftGraphTransport::diagnose($config));
    }

    /** Generuje nowy losowy token furtki awaryjnej i zapisuje w ustawieniach. */
    public function regenerateEmergencyToken(): RedirectResponse
    {
        SiteSetting::current()->update(['emergency_login_token' => Str::random(24)]);

        return redirect()->route('admin.ustawienia.edit', ['tab' => 'login'])
            ->with('status', 'Nowy adres dostępu awaryjnego został wygenerowany.');
    }

    /** Wysyła ręczne powiadomienie push do wszystkich subskrybentów. */
    public function sendPush(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'push_title' => ['required', 'string', 'max:80'],
            'push_body'  => ['required', 'string', 'max:200'],
            'push_url'   => ['nullable', 'url', 'max:500'],
        ]);

        $service = new \App\Services\PushNotificationService();
        $count = $service->send(
            $data['push_title'],
            $data['push_body'],
            $data['push_url'] ?? '/'
        );

        return redirect()->back()->with('status', "Powiadomienie push wysłane do {$count} subskrybentów.");
    }

    public function envEdit()
    {
        $path  = base_path('.env');
        $lines = file_exists($path) ? file($path, FILE_IGNORE_NEW_LINES) : [];

        return view('admin.settings.env', ['lines' => $lines]);
    }

    public function envUpdate(Request $request): RedirectResponse
    {
        $path = base_path('.env');

        if (! file_exists($path)) {
            return back()->with('error', 'Plik .env nie istnieje.');
        }

        $incoming = $request->input('env', []);
        $raw      = file($path, FILE_IGNORE_NEW_LINES);
        $output   = [];

        foreach ($raw as $line) {
            if (preg_match('/^([A-Z0-9_]+)\s*=\s*(.*)/i', $line, $m)) {
                $key = $m[1];
                if (array_key_exists($key, $incoming)) {
                    $val = $incoming[$key];
                    // Re-quote if value contains spaces or special chars and original was quoted
                    if (preg_match('/\s/', $val) || str_contains($val, '#')) {
                        $val = '"' . addcslashes($val, '"\\') . '"';
                    }
                    $output[] = $key . '=' . $val;
                    continue;
                }
            }
            $output[] = $line;
        }

        file_put_contents($path, implode("\n", $output) . "\n");

        Artisan::call('config:clear');
        Artisan::call('cache:clear');

        return back()->with('status', 'Plik .env został zaktualizowany. Konfiguracja wyczyszczona.');
    }
}
