<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Support\PublicationAlerts;
use App\Support\SpamGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Zapis na wiadomości o nowych publikacjach i zmianach (działanie „Działalność wydawnicza”). Zgłoszenie trafia do Mautica. */
class PublicationAlertController extends Controller
{
    public function store(Request $request, Project $project)
    {
        abort_unless($project->is_published && $project->isPublishing() && PublicationAlerts::enabled(), 404);

        $target = redirect()->to(route('projects.show', $project).'#powiadomienia');
        $validator = validator($request->all(), [
            'first_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:190'],
            'consent' => ['accepted'],
        ], [
            'email.required' => 'Wpisz adres e-mail.',
            'email.email' => 'Wpisz poprawny adres e-mail, np. jan@example.pl.',
            'consent.accepted' => 'Zaznacz zgodę, żebyśmy mogli do Ciebie pisać.',
        ]);
        if ($validator->fails()) {
            return $target->withErrors($validator, 'publicationAlerts')->withInput();
        }
        $data = $validator->validated();

        if ($spam = SpamGuard::inspect($request, [$data['first_name'] ?? '', $data['email']], 'powiadomienia-o-publikacjach')) {
            return $spam['silent']
                ? $target->with('publication_alerts_sent', true)
                : $target->withErrors(['spam' => $spam['message']], 'publicationAlerts')->withInput();
        }

        if (! PublicationAlerts::subscribe($data['email'], $data['first_name'] ?? null)) {
            Log::warning('Zapis na wiadomości o publikacjach: Mautic nie przyjął zgłoszenia.');

            return $target->withErrors(['send' => 'Nie udało się zapisać adresu. Spróbuj za 10 minut albo napisz na kontakt@feer.org.pl.'], 'publicationAlerts')->withInput();
        }

        return $target->with('publication_alerts_sent', true);
    }
}
