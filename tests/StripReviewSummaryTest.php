<?php

// Standalone regression test: php tests/StripReviewSummaryTest.php

namespace Magento\Review\Block\Product {
    class ReviewRenderer
    {
    }
}

namespace {
    require __DIR__ . '/../Plugin/StripReviewSummary.php';

    $plugin = new \OuterEdge\StructuredData\Plugin\StripReviewSummary();
    $renderer = new \Magento\Review\Block\Product\ReviewRenderer();

    $alpineLink = <<<'HTML'
<a
    class="btn-primary"
    href="#review-form"
    x-data="{show: true}"
    @click.prevent="$dispatch('open-reviews'), show = false"
    x-show="show"
>Write a review</a>
HTML;

    $hyvaSummary = <<<'HTML'
<a
    href="#customer-review-list"
    itemprop="aggregateRating"
    itemscope
    itemtype="https://schema.org/AggregateRating"
>
    <span hidden itemprop="ratingValue">4.5</span>
    <span hidden itemprop="reviewCount">12</span>
    <span role="img" class="rating-summary" aria-label="Product – 4.5 out of 5 stars">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 2l3 7h7l-5.5 4 2 7-6.5-4.5L5.5 20l2-7L2 9h7z"/></svg>
    </span>
</a>
HTML;

    $hyvaSummaryStripped = <<<'HTML'
<a
    href="#customer-review-list"
>
    <span hidden>4.5</span>
    <span hidden>12</span>
    <span role="img" class="rating-summary" aria-label="Product – 4.5 out of 5 stars">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 2l3 7h7l-5.5 4 2 7-6.5-4.5L5.5 20l2-7L2 9h7z"/></svg>
    </span>
</a>
HTML;

    $cases = [
        'empty' => ['', ''],
        'whitespace' => [" \n\t", " \n\t"],
        'null' => [null, null],
        'Alpine link without microdata is untouched' => [$alpineLink, $alpineLink],
        'Hyva summary with SVG stars' => [$hyvaSummary, $hyvaSummaryStripped],
        'microdata alongside Alpine on the same tag' => [
            '<a itemprop="name" href="#review-form" @click.prevent="$dispatch(\'open-reviews\'), show = false">Write</a>',
            '<a href="#review-form" @click.prevent="$dispatch(\'open-reviews\'), show = false">Write</a>',
        ],
        'greater-than inside a quoted value' => [
            '<div x-show="count > 0" itemprop="x" :class="{ a: b > c }">ok</div>',
            '<div x-show="count > 0" :class="{ a: b > c }">ok</div>',
        ],
        'case, value forms and spacing' => [
            "<div ITEMSCOPE ItemProp = 'a' itemtype=thing class=\"k\">ok</div>",
            '<div class="k">ok</div>',
        ],
        'similar attribute names are kept' => [
            '<div data-itemprop="keep" itemproperty="keep" x-itemtype="keep">ok</div>',
            '<div data-itemprop="keep" itemproperty="keep" x-itemtype="keep">ok</div>',
        ],
        'microdata names inside values and text are kept' => [
            '<div title="itemprop=&quot;x&quot;" x-data="{ s: \'itemscope itemtype=y\' }">itemprop="name"</div>',
            '<div title="itemprop=&quot;x&quot;" x-data="{ s: \'itemscope itemtype=y\' }">itemprop="name"</div>',
        ],
        'self-closing and boolean attributes' => ['<br itemprop/><meta itemscope />', '<br/><meta />'],
        'unquoted value ending in a slash' => ['<p itemtype=x/>text</p>', '<p>text</p>'],
        'multibyte text is preserved' => [
            '<span itemprop="name">Zażółć gęślą jaźń – 日本語 ★</span>',
            '<span>Zażółć gęślą jaźń – 日本語 ★</span>',
        ],
        'malformed attribute stops stripping for that tag' => [
            '<p class="a"itemprop=x>ok</p>',
            '<p class="a"itemprop=x>ok</p>',
        ],
        'closing tags and comments are left alone' => [
            '<!-- note --><div itemscope>ok</div><!-- /note -->',
            '<!-- note --><div>ok</div><!-- /note -->',
        ],
    ];

    $failures = 0;
    foreach ($cases as $name => [$input, $expected]) {
        $actual = $plugin->afterGetReviewsSummaryHtml($renderer, $input);
        if ($actual !== $expected) {
            $failures++;
            fwrite(
                STDERR,
                $name . " failed\nExpected: " . var_export($expected, true)
                . "\nActual:   " . var_export($actual, true) . "\n"
            );
        }
    }

    if ($failures > 0) {
        exit(1);
    }

    fwrite(STDOUT, count($cases) . " cases passed\n");
}
