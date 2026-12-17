<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;

/**
 * Przekierowania skrótowe na zewnętrzne profile organizacji (Instagram, Facebook, LinkedIn, TikTok, Mastodon, YouTube).
 *
 * Metody: instagram(), facebook(), linkedin(), tiktok(), mastodon(), youtube().
 *
 * @author Ziemowit Gil <ziemowit.gil@feer.org.pl>
 */
class ShortcutController extends Controller
{

    /** Przekierowuje na profil organizacji w serwisie Instagram. */
    public function instagram()
    {
        return $this->away(SiteSetting::current()->instagram_url);
    }

    /** Przekierowuje na profil organizacji w serwisie Facebook. */
    public function facebook()
    {
        return $this->away(SiteSetting::current()->facebook_url);
    }

    /** Przekierowuje na profil organizacji w serwisie LinkedIn. */
    public function linkedin()
    {
        return $this->away(SiteSetting::current()->linkedin_url);
    }

    /** Przekierowuje na profil organizacji w serwisie TikTok. */
    public function tiktok()
    {
        return $this->away(SiteSetting::current()->tiktok_url);
    }

    /** Przekierowuje na profil organizacji w Mastodonie. */
    public function mastodon()
    {
        return $this->away(SiteSetting::current()->mastodon_url);
    }

    /** Przekierowuje na kanał organizacji w serwisie YouTube. */
    public function youtube()
    {
        return $this->away(SiteSetting::current()->youtube_url);
    }

    /**
     * Przekieruj na zewnętrzny adres, a gdy go nie ustawiono — na stronę główną.
     */
    private function away(?string $url)
    {
        return filled($url) ? redirect()->away($url) : redirect()->route('home');
    }
}
