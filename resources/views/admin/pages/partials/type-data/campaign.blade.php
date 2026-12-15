{{-- ═══ KAMPANIA: strona docelowa z jednym celem ═══ --}}
@php
    $campForms = \App\Models\SiteSetting::current()->isModuleEnabled('forms')
        ? \App\Models\FormDefinition::where('is_active', true)->orderBy('title')->get(['slug', 'title'])
        : collect();
    $campColors = \App\PageTypes\Types\Intro::COLORS;
    $campColor = isset($campColors[$td['camp_color'] ?? '']) ? $td['camp_color'] : 'blue';
@endphp
<div data-type-fields="campaign" class="space-y-5 border-t border-gray-100 pt-5 {{ $currentType === 'campaign' ? '' : 'hidden' }}">
    <p class="text-sm font-bold uppercase tracking-wide text-muted">Kampania</p>
    <p class="text-sm text-ink">Strona z jednym celem: nagłówek, korzyści, opinie i jeden formularz. Nie pokazuje menu ani stopki witryny, żeby nic nie odciągało od celu. Nagłówkiem jest tytuł strony, a treść strony (edytor) to opis akcji pod nagłówkiem.</p>

    <fieldset class="{{ $box }}">
        <legend class="text-xs font-bold uppercase text-muted">Góra strony</legend>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="td-camp-kicker" class="{{ $lbl }}">Nadtytuł (opcjonalnie)</label>
                <input type="text" id="td-camp-kicker" name="type_data[camp_kicker]" value="{{ $td['camp_kicker'] ?? '' }}" maxlength="80" placeholder="np. Zapisy do 31 stycznia" class="{{ $inp }}">
            </div>
            <fieldset>
                <legend class="{{ $lbl }}">Kolor góry strony</legend>
                <div class="flex flex-wrap gap-x-5 gap-y-2">
                    @foreach ($campColors as $value => $c)
                        <label class="flex items-center gap-2 text-sm">
                            <input type="radio" name="type_data[camp_color]" value="{{ $value }}" @checked($campColor === $value) class="border-gray-500 text-brand-dark focus:ring-brand-dark">
                            <span class="inline-block h-4 w-4 rounded-sm" style="background: {{ $c['bg'] }}" aria-hidden="true"></span> {{ $c['label'] }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </div>
        <div>
            <label for="td-camp-lead" class="{{ $lbl }}">Zdanie pod nagłówkiem: co zyskuje odbiorca</label>
            <textarea id="td-camp-lead" name="type_data[lead]" rows="2" class="{{ $inp }}">{{ $td['lead'] ?? '' }}</textarea>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="td-camp-image" class="{{ $lbl }}">Zdjęcie obok nagłówka (opcjonalnie)</label>
                <input type="text" id="td-camp-image" name="type_data[camp_image]" value="{{ $td['camp_image'] ?? '' }}" data-library-url placeholder="/storage/… albo https://…" class="{{ $inp }}">
            </div>
            <div>
                <label for="td-camp-image-alt" class="{{ $lbl }}">Tekst alternatywny zdjęcia</label>
                <input type="text" id="td-camp-image-alt" name="type_data[camp_image_alt]" value="{{ $td['camp_image_alt'] ?? '' }}" maxlength="200" aria-describedby="td-camp-image-alt-help" class="{{ $inp }}">
                <p id="td-camp-image-alt-help" class="mt-1 text-xs text-muted">Zostaw puste, gdy zdjęcie jest tylko ozdobą.</p>
            </div>
        </div>
    </fieldset>

    <fieldset class="{{ $box }}">
        <legend class="text-xs font-bold uppercase text-muted">Cel: formularz albo przycisk</legend>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="td-camp-form" class="{{ $lbl }}">Formularz na stronie</label>
                <select id="td-camp-form" name="type_data[camp_form]" class="{{ $inp }}" aria-describedby="td-camp-form-help">
                    <option value="">— bez formularza (sam przycisk) —</option>
                    @foreach ($campForms as $f)
                        <option value="{{ $f->slug }}" @selected(($td['camp_form'] ?? '') === $f->slug)>{{ $f->title }}</option>
                    @endforeach
                </select>
                <p id="td-camp-form-help" class="mt-1 text-xs text-muted">Formularz z modułu Formularze. Przycisk na górze strony przewija wtedy do formularza.</p>
            </div>
            <div>
                <label for="td-camp-form-heading" class="{{ $lbl }}">Nagłówek nad formularzem</label>
                <input type="text" id="td-camp-form-heading" name="type_data[camp_form_heading]" value="{{ $td['camp_form_heading'] ?? '' }}" maxlength="160" placeholder="Zapisz się" class="{{ $inp }}">
            </div>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <label for="td-camp-cta-label" class="{{ $lbl }}">Napis na przycisku</label>
                <input type="text" id="td-camp-cta-label" name="type_data[cta_label]" value="{{ $td['cta_label'] ?? '' }}" maxlength="80" placeholder="Zapisz się" class="{{ $inp }}">
            </div>
            <div>
                <label for="td-camp-cta-url" class="{{ $lbl }}">Adres przycisku (gdy nie ma formularza)</label>
                <input type="text" id="td-camp-cta-url" name="type_data[cta_url]" value="{{ $td['cta_url'] ?? '' }}" placeholder="/wsparcie/darowizna albo https://…" class="{{ $inp }}">
            </div>
        </div>
        <div>
            <label for="td-camp-note" class="{{ $lbl }}">Drobny dopisek pod formularzem albo przyciskiem (opcjonalnie)</label>
            <input type="text" id="td-camp-note" name="type_data[camp_note]" value="{{ $td['camp_note'] ?? '' }}" maxlength="600" placeholder="np. Udział jest bezpłatny. Liczba miejsc ograniczona." class="{{ $inp }}">
        </div>
    </fieldset>

    <div class="{{ $box }}" data-td-repeater>
        <p class="text-xs font-bold uppercase text-muted">Korzyści (ikona, tytuł, opis)</p>
        <div>
            <label for="td-camp-benefits-h" class="{{ $lbl }}">Nagłówek sekcji</label>
            <input type="text" id="td-camp-benefits-h" name="type_data[camp_benefits_heading]" value="{{ $td['camp_benefits_heading'] ?? '' }}" maxlength="120" placeholder="Co zyskujesz" class="{{ $inp }}">
        </div>
        <div data-td-rows class="space-y-2">
            @foreach ($tdRows('benefits') as $i => $row)
                <div data-td-row class="grid gap-2 sm:grid-cols-[10rem_1fr_2fr_auto]">
                    <input type="text" name="type_data[benefits][{{ $i }}][icon]" value="{{ $row['icon'] ?? '' }}" placeholder="fa-solid fa-check" data-icon-picker data-icon-format="class" aria-label="Ikona" class="{{ $inp }} font-mono text-xs">
                    <input type="text" name="type_data[benefits][{{ $i }}][title]" value="{{ $row['title'] ?? '' }}" placeholder="Tytuł korzyści" aria-label="Tytuł korzyści" class="{{ $inp }}">
                    <input type="text" name="type_data[benefits][{{ $i }}][text]" value="{{ $row['text'] ?? '' }}" placeholder="Krótki opis" aria-label="Opis korzyści" class="{{ $inp }}">
                    <button type="button" data-td-remove class="{{ $rmBtn }}" aria-label="Usuń korzyść"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                </div>
            @endforeach
        </div>
        <button type="button" data-td-add class="{{ $addBtn }}"><i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj korzyść</button>
        <template data-td-template>
            <div data-td-row class="grid gap-2 sm:grid-cols-[10rem_1fr_2fr_auto]">
                <input type="text" name="type_data[benefits][__INDEX__][icon]" placeholder="fa-solid fa-check" data-icon-picker data-icon-format="class" aria-label="Ikona" class="{{ $inp }} font-mono text-xs">
                <input type="text" name="type_data[benefits][__INDEX__][title]" placeholder="Tytuł korzyści" aria-label="Tytuł korzyści" class="{{ $inp }}">
                <input type="text" name="type_data[benefits][__INDEX__][text]" placeholder="Krótki opis" aria-label="Opis korzyści" class="{{ $inp }}">
                <button type="button" data-td-remove class="{{ $rmBtn }}" aria-label="Usuń korzyść"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
            </div>
        </template>
    </div>

    <div class="{{ $box }}" data-td-repeater>
        <p class="text-xs font-bold uppercase text-muted">Opinie (cytat i podpis)</p>
        <div>
            <label for="td-camp-opinions-h" class="{{ $lbl }}">Nagłówek sekcji</label>
            <input type="text" id="td-camp-opinions-h" name="type_data[camp_opinions_heading]" value="{{ $td['camp_opinions_heading'] ?? '' }}" maxlength="120" placeholder="Co mówią uczestnicy" class="{{ $inp }}">
        </div>
        <div data-td-rows class="space-y-2">
            @foreach ($tdRows('testimonials') as $i => $row)
                <div data-td-row class="grid gap-2 sm:grid-cols-[3fr_1fr_auto]">
                    <textarea rows="2" name="type_data[testimonials][{{ $i }}][text]" placeholder="Treść opinii" aria-label="Treść opinii" class="{{ $inp }}">{{ $row['text'] ?? '' }}</textarea>
                    <input type="text" name="type_data[testimonials][{{ $i }}][author]" value="{{ $row['author'] ?? '' }}" placeholder="Podpis, np. Anna, uczestniczka" aria-label="Podpis pod opinią" class="{{ $inp }}">
                    <button type="button" data-td-remove class="{{ $rmBtn }}" aria-label="Usuń opinię"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                </div>
            @endforeach
        </div>
        <button type="button" data-td-add class="{{ $addBtn }}"><i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj opinię</button>
        <template data-td-template>
            <div data-td-row class="grid gap-2 sm:grid-cols-[3fr_1fr_auto]">
                <textarea rows="2" name="type_data[testimonials][__INDEX__][text]" placeholder="Treść opinii" aria-label="Treść opinii" class="{{ $inp }}"></textarea>
                <input type="text" name="type_data[testimonials][__INDEX__][author]" placeholder="Podpis, np. Anna, uczestniczka" aria-label="Podpis pod opinią" class="{{ $inp }}">
                <button type="button" data-td-remove class="{{ $rmBtn }}" aria-label="Usuń opinię"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
            </div>
        </template>
    </div>
</div>
