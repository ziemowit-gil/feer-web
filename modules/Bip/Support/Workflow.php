<?php

declare(strict_types=1);

namespace Modules\Bip\Support;

use App\Models\BipDocument;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Obieg akceptacji BIP. Redaktor wprowadzający nie publikuje sam: nowy dokument „do publikacji” czeka
 * na zatwierdzenie (ukryty), a zmiana opublikowanego dokumentu trafia do pending_changes i wchodzi dopiero
 * po zatwierdzeniu (publiczna wersja do tego czasu się nie zmienia). Zatwierdza redaktor zatwierdzający
 * albo administrator — z wpisem „zatwierdził” w metryczce.
 */
final class Workflow
{
    /** Pola, które zgłoszona zmiana opublikowanego dokumentu może zmienić. */
    private const CHANGEABLE = ['title', 'slug', 'category', 'bip_category_id', 'content', 'summary', 'order', 'author_name', 'produced_at', 'published_at', 'archived_at', 'archive_reason'];

    /** Nowy dokument redaktora wprowadzającego: zamiast publikacji — zgłoszenie. */
    public static function prepareNew(array $data, ?User $user): array
    {
        if (! BipRoles::requiresApproval($user)) {
            return $data;
        }
        $wantsPublish = (bool) ($data['is_published'] ?? false);
        $data['is_published'] = false;
        if ($wantsPublish) {
            $data['pending_approval'] = true;
            $data['submitted_by_id'] = $user?->id;
        }

        return $data;
    }

    /**
     * Zmiana istniejącego dokumentu. Zwraca true, gdy zmianę tylko zgłoszono (opublikowany dokument się nie zmienia).
     */
    public static function update(BipDocument $document, array $data, Request $request): bool
    {
        $user = $request->user();
        if (! BipRoles::requiresApproval($user)) {
            $document->fill($data);
            // Zatwierdzający publikuje od razu — zarazem zamyka zgłoszenie redaktora, jeśli było.
            if (BipSchema::document('pending_approval') && ($data['is_published'] ?? false)) {
                $document->forceFill(['pending_approval' => false, 'pending_changes' => null]);
                if (! $document->getOriginal('is_published')) {
                    $document->forceFill(['approved_by' => $user?->id, 'approved_at' => now()]);
                }
            }

            return false;
        }

        if ($document->is_published) {
            $changes = array_intersect_key($data, array_flip(self::CHANGEABLE));
            $changes['_reason'] = trim((string) $request->input('change_reason', ''));
            $document->forceFill([
                'pending_approval' => true,
                'submitted_by_id' => $user?->id,
                'pending_changes' => json_encode($changes, JSON_UNESCAPED_UNICODE),
                'rejection_reason' => null,
            ]);
            $document->saveQuietly();
            activity('bip-workflow')->causedBy($user)->performedOn($document)->event('submitted')
                ->withProperties(['label' => $document->title, 'reason' => $changes['_reason']])->log('Zgłoszenie zmiany do zatwierdzenia');

            return true;
        }

        $wantsPublish = (bool) ($data['is_published'] ?? false);
        $data['is_published'] = false;
        $data['pending_approval'] = $wantsPublish;
        $data['submitted_by_id'] = $wantsPublish ? $user?->id : $document->submitted_by_id;
        $document->fill($data);

        return false;
    }

    public static function approve(BipDocument $document, User $approver): void
    {
        $pending = json_decode((string) $document->pending_changes, true) ?: [];
        $reason = $pending['_reason'] ?? null;
        unset($pending['_reason']);

        $document->fill($pending);
        $document->forceFill([
            'is_published' => true,
            'published_at' => $document->published_at ?? now(),
            'pending_approval' => false,
            'pending_changes' => null,
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'rejection_reason' => null,
        ]);
        $document->revisionReason = trim(($reason ?: ($pending ? 'Zmiana zgłoszona przez redaktora' : 'Publikacja')).' — zatwierdził(a) '.$approver->name);
        $document->save();
    }

    public static function reject(BipDocument $document, User $approver, string $reason): void
    {
        $document->forceFill(['pending_approval' => false, 'pending_changes' => null, 'rejection_reason' => mb_substr($reason, 0, 500)]);
        $document->saveQuietly();
        activity('bip-workflow')->causedBy($approver)->performedOn($document)->event('rejected')
            ->withProperties(['label' => $document->title, 'reason' => $reason])->log('Odrzucenie zgłoszenia BIP');
    }
}
