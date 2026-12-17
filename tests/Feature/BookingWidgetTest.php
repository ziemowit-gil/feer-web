<?php

namespace Tests\Feature;

use App\Support\Blocks\BlockTypeRegistry;
use App\Support\BookingWidget;
use App\Support\ShortcodeParser;
use Tests\TestCase;

class BookingWidgetTest extends TestCase
{
    public function test_shortcode_renders_embed_script_with_noscript_link(): void
    {
        $html = ShortcodeParser::render('<p>[rezerwacje: typ=spotkanie-w-biurze; tryb=przycisk; napis=Umów wizytę]</p>');

        $this->assertStringContainsString('src="https://rezerwacje.feer.org.pl/embed.js"', $html);
        $this->assertStringContainsString('data-typ="spotkanie-w-biurze"', $html);
        $this->assertStringContainsString('data-tryb="przycisk"', $html);
        $this->assertStringContainsString('data-napis="Umów wizytę"', $html);
        $this->assertStringContainsString('<noscript><p><a href="https://rezerwacje.feer.org.pl/?typ=spotkanie-w-biurze"', $html);
        $this->assertStringNotContainsString('<p><div', $html);
        $this->assertTrue(ShortcodeParser::has('[rezerwacje]'));
    }

    public function test_options_are_sanitized(): void
    {
        $o = BookingWidget::parse(' typ=../x"; tryb=zly; napis=<b>Hej</b>; gospodarz=3a');

        $this->assertSame(['typ' => '', 'tryb' => 'ramka', 'napis' => 'Hej', 'gospodarz' => 0], $o);
        $this->assertStringNotContainsString('"x', BookingWidget::render($o));
    }

    public function test_block_builds_shortcode_and_rejects_bad_type(): void
    {
        $block = BlockTypeRegistry::all()['booking'];

        $ok = ['title' => 'Umów się', 'level' => '2', 'intro' => '', 'tryb' => 'ramka', 'napis' => '', 'typ' => 'spotkanie-w-biurze'];
        $this->assertSame([], $block->errors($ok));
        $this->assertStringContainsString('<h2>Umów się</h2><p>[rezerwacje: typ=spotkanie-w-biurze]</p>', $block->render($ok));
        $this->assertNotSame([], $block->errors(['typ' => 'Zły Adres'] + $ok));
    }
}
