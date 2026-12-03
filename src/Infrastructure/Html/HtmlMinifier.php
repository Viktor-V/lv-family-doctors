<?php

declare(strict_types=1);

namespace App\Infrastructure\Html;

use voku\helper\HtmlMin;

final readonly class HtmlMinifier
{
    public function minify(string $html): string
    {
        $minifier = new HtmlMin();
        $minifier
            ->doRemoveComments()
            ->doRemoveOmittedHtmlTags(false)
            ->doRemoveOmittedQuotes(false)
            ->doRemoveDefaultAttributes(false)
            ->doRemoveEmptyAttributes(false)
            ->doRemoveSpacesBetweenTags(false)
            ->doSortCssClassNames(false)
            ->doSortHtmlAttributes(false)
            ->doOptimizeAttributes(false);

        return $minifier->minify($html);
    }
}
