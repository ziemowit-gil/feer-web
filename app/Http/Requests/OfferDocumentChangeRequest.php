<?php

namespace App\Http\Requests;

use App\Models\OfferDocumentChange;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Walidacja pozycji „Nowości i zmiany 2027”: pola porównania tylko przy ofercie, dokument tylko przy zmianie dokumentu. */
class OfferDocumentChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'scope' => ['required', Rule::in(array_keys(OfferDocumentChange::SCOPES))],
            'change_type' => ['required', Rule::in(array_keys(OfferDocumentChange::TYPES))],
            'audience' => ['required', Rule::in(array_keys(OfferDocumentChange::AUDIENCES))],
            'title' => ['required', 'string', 'max:255'],
            'what_changed' => ['required', 'string', 'max:3000'],
            'state_2026' => ['nullable', 'string', 'max:1000'],
            'state_2027' => ['nullable', 'string', 'max:1000'],
            'why_changed' => ['nullable', 'string', 'max:3000'],
            'effective_from' => ['nullable', 'date'],
            'quarter' => ['nullable', 'integer', Rule::in(array_keys(OfferDocumentChange::QUARTERS))],
            'media_id' => ['nullable', 'integer', 'exists:media,id'],
            'document_url' => ['nullable', 'string', 'max:2000', 'regex:#^(https?://|/)#i'],
            'related_page_id' => ['nullable', 'integer', 'exists:pages,id'],
            'is_highlighted' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'scope' => 'zakres', 'change_type' => 'rodzaj zmiany', 'audience' => 'kogo dotyczy', 'title' => 'tytuł', 'what_changed' => 'jaka zmiana',
            'state_2026' => 'było w 2026', 'state_2027' => 'jest w 2027', 'why_changed' => 'dlaczego',
            'effective_from' => 'obowiązuje od', 'quarter' => 'kwartał', 'media_id' => 'plik z biblioteki',
            'document_url' => 'adres dokumentu', 'related_page_id' => 'powiązana strona',
        ];
    }

    public function messages(): array
    {
        return ['document_url.regex' => 'Adres dokumentu musi zaczynać się od https:// albo /.'];
    }

    /** Dane do zapisu: pola spoza zakresu są czyszczone, żeby nie zostawały ukryte wartości. */
    public function prepared(): array
    {
        $data = $this->validated();
        $data['is_highlighted'] = $this->boolean('is_highlighted');
        $data['is_published'] = $this->boolean('is_published');

        if ($data['scope'] === 'document') {
            $data['state_2026'] = null;
            $data['state_2027'] = null;
            // Formularz wysyła tylko jedno źródło pliku (drugie pole jest wyłączone) — drugie czyścimy.
            $data['media_id'] = $data['media_id'] ?? null;
            $data['document_url'] = $data['media_id'] ? null : ($data['document_url'] ?? null);
        } else {
            $data['media_id'] = null;
            $data['document_url'] = null;
        }

        return $data;
    }
}
