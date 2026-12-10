<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\JobOffer;
use App\Models\News;
use App\Models\Page;
use App\Models\VolunteerAd;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('content:auto-archive')]
#[Description('Archiwizuje przeterminowane wydarzenia, oferty wolontariatu i pracy, wpisy i strony po dacie ważności (HasExpiry, akcja „do archiwum”).')]
class AutoArchiveContent extends Command
{
    public function handle(): int
    {
        $now = now();

        // Wydarzenia: zakończone (koniec, a gdy go brak — początek, minął).
        $events = Event::query()
            ->whereNull('archived_at')
            ->whereRaw('COALESCE(ends_at, starts_at) < ?', [$now])
            ->update(['archived_at' => $now]);

        // Oferty wolontariatu i pracy: termin minął, a po nim treść ma trafić do archiwum (nie „zostaw z banerem”).
        $ads = VolunteerAd::query()->whereNull('archived_at')->expiredToArchive()->update(['archived_at' => $now]);
        $offers = JobOffer::query()->whereNull('archived_at')->expiredToArchive()->update(['archived_at' => $now]);

        // Wpisy i strony po dacie ważności dostają znacznik „archiwalne” (listy i tak chowają je bez crona).
        $news = News::query()->where('is_archived', false)->expiredToArchive()->update(['is_archived' => true]);
        $pages = Page::hasExpiryDateColumn()
            ? Page::query()->where('is_archived', false)->expiredToArchive()->update(['is_archived' => true])
            : 0;

        $this->info("Zarchiwizowano: wydarzenia — {$events}, oferty wolontariatu — {$ads}, oferty pracy — {$offers}, wpisy — {$news}, strony — {$pages}.");

        return self::SUCCESS;
    }
}
