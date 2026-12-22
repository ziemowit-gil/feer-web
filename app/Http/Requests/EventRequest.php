<?php

namespace App\Http\Requests;

use App\Models\Event;
use App\Models\SiteSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dostęp pilnuje middleware trasy (module-access:events)
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'lead' => ['required', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:10000'],
            'benefits' => ['nullable', 'string', 'max:5000'],
            'show_benefits' => ['sometimes', 'boolean'],
            'facilitator_id' => ['nullable', 'exists:facilitators,id'],
            'facilitator_name' => ['nullable', 'string', 'max:160'],
            'facilitator_role' => ['nullable', 'string', 'max:160'],
            'facilitator_bio' => ['nullable', 'string', 'max:2000'],
            'facilitator_website' => ['nullable', 'url', 'max:500'],
            'facilitator_linkedin' => ['nullable', 'url', 'max:500'],
            'facilitator_facebook' => ['nullable', 'url', 'max:500'],
            'facilitator_instagram' => ['nullable', 'url', 'max:500'],
            'facilitator_twitter' => ['nullable', 'url', 'max:500'],
            'facilitator_photo' => ['nullable', 'image', 'max:4096'],
            'remove_facilitator_photo' => ['sometimes', 'boolean'],
            'cover' => ['nullable', 'image', 'max:4096'],
            'remove_cover' => ['sometimes', 'boolean'],
            'type' => ['required', Rule::in(array_keys(Event::TYPES)),
                // Rodzaj ukryty w Ustawienia → Moduły — chyba że to bieżący rodzaj edytowanego wydarzenia.
                Rule::notIn(SiteSetting::current()->blockedOptionsExcept('event_types', $this->route('event')?->type))],
            'mode' => ['required', Rule::in(array_keys(Event::MODES))],
            // Lokalizacja wymagana, gdy wydarzenie nie jest w pełni zdalne.
            'location' => ['nullable', 'required_unless:mode,zdalnie', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'online_url' => ['nullable', 'url', 'max:500'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'registration_url' => ['nullable', 'url', 'max:500'],
            'registration_cta_label' => ['nullable', 'string', 'max:60'],
            'szo_form_slug' => ['nullable', 'string', 'max:120'],
            'hide_registration' => ['sometimes', 'boolean'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'capacity_note' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'price_info' => ['nullable', 'string', 'max:100'],
            'audience' => ['required', 'string', 'max:60'],
            'is_published' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'order' => ['nullable', 'integer', 'min:0'],
            'slug' => ['nullable', 'string', 'max:200'],
            'faqs' => ['nullable', 'array'],
            'faqs.*.question' => ['nullable', 'string', 'max:255'],
            'faqs.*.answer' => ['nullable', 'string', 'max:2000'],
            // Pytania z globalnego FAQ dopinane relacją (event_global_faq), bez kopiowania treści.
            'global_faqs' => ['nullable', 'array'],
            'global_faqs.*' => ['integer', 'exists:faqs,id'],
            'recurrence_type' => ['nullable', Rule::in(array_keys(Event::RECURRENCE_TYPES))],
            'recurrence_ends_at' => ['nullable', 'date', 'after:starts_at'],
            'delete_series' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'location.required_unless' => 'Podaj miejsce (chyba że wydarzenie jest w pełni zdalne).',
            'ends_at.after_or_equal' => 'Termin zakończenia nie może być wcześniejszy niż rozpoczęcia.',
            'recurrence_ends_at.after' => 'Data zakończenia serii musi być po dacie pierwszego wystąpienia.',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'tytuł',
            'lead' => 'krótki opis',
            'starts_at' => 'termin rozpoczęcia',
            'ends_at' => 'termin zakończenia',
        ];
    }
}
