<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Html;

use App\Infrastructure\Html\HtmlMinifier;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class HtmlMinifierTest extends TestCase
{
    #[Test]
    public function itRemovesIndentationButKeepsInlineSpacesAndClosingTags(): void
    {
        $html = <<<'HTML'
            <div class="card">
                <span>Pr</span> <span>08:00–16:00</span>
                <p>Hello <strong>world</strong>!</p>
            </div>
            HTML;

        $minified = new HtmlMinifier()->minify($html);

        self::assertStringNotContainsString("\n            ", $minified);
        self::assertStringContainsString('<span>Pr</span> <span>08:00–16:00</span>', $minified);
        self::assertStringContainsString('</p>', $minified);
        self::assertStringContainsString('class="card"', $minified);
    }
}
