{{-- Oznaczenie informacji archiwalnej na stronie dokumentu BIP (kontrast ≥ 4,5:1, ramka z lewej, nie sam kolor). --}}
@if (method_exists($bipDocument, 'isArchived') && \Modules\Bip\Support\BipSchema::document('archived_at') && $bipDocument->isArchived())
    <div role="note" class="bip-archived" style="margin:0 0 1.5rem;padding:1rem 1.25rem;border-left:4px solid #92400e;background:#fffbeb;color:#1d1d1a;border-radius:0 .375rem .375rem 0">
        <p style="margin:0;font-weight:800">Informacja archiwalna</p>
        <p style="margin:.25rem 0 0">Przeniesiona do archiwum {{ $bipDocument->archived_at->locale('pl')->isoFormat('D MMMM YYYY, [godz.] HH:mm') }}@if ($bipDocument->archive_reason). Powód: {{ $bipDocument->archive_reason }}@endif. Treść może być nieaktualna.</p>
    </div>
@endif
