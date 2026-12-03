<?php

declare(strict_types=1);

namespace Modules\Bip\Support;

use App\Models\BipDocument;
use App\Models\ContentRevision;
use App\Models\SiteSetting;
use Illuminate\Support\Collection;
use Modules\Bip\Models\BipCategory;
use RuntimeException;
use XMLWriter;
use ZipArchive;

/**
 * Eksport całego BIP bieżącej witryny do paczki ZIP:
 *  - bip.xml — podmiot, menu przedmiotowe, wszystkie dokumenty (także archiwalne i dawniej usunięte do kosza)
 *    z metryczką, wszystkimi wersjami (data, redaktor, powód) i listą załączników z metadanymi,
 *  - html/ — czytelna kopia stron (index.html, dokument.html) do przeglądania bez CMS,
 *  - pliki/<dokument>/ — załączniki.
 * Kopia całej bazy i plików: istniejący moduł Kopie zapasowe (`php artisan backup:run`).
 */
final class BipExporter
{
    public function export(string $path): string
    {
        $site = SiteSetting::current();
        $documents = BipDocument::withTrashed()->forCurrentSite()->with(['creator', 'updater', 'media'])->orderBy('category')->orderBy('title')->get();
        $categories = SubjectMenu::available() ? BipCategory::forCurrentSite()->orderBy('order')->get() : collect();

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Nie można utworzyć pliku {$path}.");
        }

        $zip->addFromString('bip.xml', $this->xml($site, $documents, $categories));
        $zip->addFromString('html/index.html', $this->htmlIndex($site, $documents));
        foreach ($documents as $doc) {
            $zip->addFromString('html/'.$doc->slug.'.html', $this->htmlDocument($site, $doc));
            foreach ($doc->getMedia('files') as $media) {
                if (is_file($media->getPath())) {
                    $zip->addFile($media->getPath(), 'pliki/'.$doc->slug.'/'.$media->file_name);
                }
            }
        }
        $zip->close();

        activity('cms')->causedBy(auth()->user())->event('exported')
            ->withProperties(['label' => 'Eksport BIP ('.$documents->count().' dokumentów)'])->log('Eksport BIP');

        return $path;
    }

    private function revisions(BipDocument $doc): Collection
    {
        return ContentRevision::with('user')->where('revisionable_type', $doc->getMorphClass())
            ->where('revisionable_id', $doc->id)->orderBy('id')->get();
    }

    private function status(BipDocument $doc): string
    {
        return match (true) {
            $doc->trashed() => 'usuniety-do-kosza',
            BipSchema::document('archived_at') && $doc->isArchived() => 'archiwalny',
            BipSchema::document('archived_at') && $doc->isScheduled() => 'zaplanowany',
            (bool) $doc->is_published => 'opublikowany',
            default => 'nieopublikowany',
        };
    }

    private function xml(SiteSetting $site, Collection $documents, Collection $categories): string
    {
        $x = new XMLWriter;
        $x->openMemory();
        $x->setIndent(true);
        $x->startDocument('1.0', 'UTF-8');
        $x->startElement('bip');
        $x->writeAttribute('wygenerowano', now()->toIso8601String());
        $x->writeAttribute('adres', url('/'));

        $x->startElement('podmiot');
        $x->writeElement('nazwa', $site->accessibilityEntityName());
        $x->writeElement('witryna', $site->site_name);
        $x->endElement();

        $x->startElement('menu-przedmiotowe');
        foreach ($categories as $c) {
            $x->startElement('dzial');
            $x->writeAttribute('id', (string) $c->id);
            if ($c->parent_id) {
                $x->writeAttribute('nadrzedny', (string) $c->parent_id);
            }
            $x->writeAttribute('adres', (string) $c->slug);
            $x->text($c->name);
            $x->endElement();
        }
        $x->endElement();

        $x->startElement('dokumenty');
        foreach ($documents as $doc) {
            $x->startElement('dokument');
            $x->writeAttribute('id', (string) $doc->id);
            $x->writeAttribute('status', $this->status($doc));
            $x->writeElement('tytul', $doc->title);
            $x->writeElement('adres', $doc->slug);
            $x->writeElement('dzial', $doc->categoryLabel());
            $x->writeElement('skrot', (string) $doc->summary);
            $x->startElement('tresc');
            $x->writeCdata(str_replace(']]>', ']]]]><![CDATA[>', (string) $doc->content));
            $x->endElement();
            $x->startElement('metryczka');
            $x->writeElement('wytworzyl', $doc->producerName());
            $x->writeElement('data-wytworzenia', $doc->producedAt()->toIso8601String());
            $x->writeElement('wprowadzil', (string) ($doc->creator?->name ?? ''));
            $x->writeElement('data-wprowadzenia', $doc->created_at->toIso8601String());
            $x->writeElement('data-udostepnienia', (string) $doc->published_at?->toIso8601String());
            $x->writeElement('ostatnia-zmiana', $doc->updated_at->toIso8601String());
            $x->writeElement('zmienil', (string) ($doc->updater?->name ?? ''));
            if (BipSchema::document('approved_by')) {
                $x->writeElement('zatwierdzil', (string) ($doc->approver?->name ?? ''));
            }
            if (BipSchema::document('archived_at') && $doc->archived_at) {
                $x->writeElement('data-archiwizacji', $doc->archived_at->toIso8601String());
                $x->writeElement('powod-archiwizacji', (string) $doc->archive_reason);
            }
            $x->endElement();

            $x->startElement('wersje');
            foreach ($this->revisions($doc) as $i => $rev) {
                $x->startElement('wersja');
                $x->writeAttribute('nr', (string) ($i + 1));
                $x->writeAttribute('data', $rev->created_at->toIso8601String());
                $x->writeAttribute('redaktor', (string) ($rev->user?->name ?? ''));
                $x->writeAttribute('powod', (string) ($rev->reason ?? ''));
                $x->writeElement('tytul', (string) ($rev->data['title'] ?? ''));
                $x->startElement('tresc');
                $x->writeCdata(str_replace(']]>', ']]]]><![CDATA[>', (string) ($rev->data['content'] ?? '')));
                $x->endElement();
                $x->endElement();
            }
            $x->endElement();

            $x->startElement('zalaczniki');
            foreach ($doc->getMedia('files') as $media) {
                $x->startElement('plik');
                $x->writeAttribute('nazwa', $media->file_name);
                $x->writeAttribute('sciezka', 'pliki/'.$doc->slug.'/'.$media->file_name);
                $x->writeAttribute('format', Attachments::format($media));
                $x->writeAttribute('rozmiar', (string) $media->size);
                $x->writeAttribute('autor', (string) $media->getCustomProperty('author', ''));
                $x->writeAttribute('data-wytworzenia', (string) $media->getCustomProperty('produced_at', ''));
                $x->writeAttribute('dodano', $media->created_at->toIso8601String());
                $x->endElement();
            }
            $x->endElement();
            $x->endElement();
        }
        $x->endElement();
        $x->endElement();
        $x->endDocument();

        return $x->outputMemory();
    }

    private function htmlIndex(SiteSetting $site, Collection $documents): string
    {
        return view('bip::export.index', ['site' => $site, 'documents' => $documents, 'status' => fn ($d) => $this->status($d)])->render();
    }

    private function htmlDocument(SiteSetting $site, BipDocument $doc): string
    {
        return view('bip::export.document', ['site' => $site, 'doc' => $doc, 'revisions' => $this->revisions($doc), 'status' => $this->status($doc)])->render();
    }
}
