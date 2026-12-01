<?php

namespace Magento\Review\Block\Product {
    class ReviewRenderer
    {
    }
}

namespace {
    require __DIR__ . '/../Plugin/StripReviewSummary.php';

    $plugin = new \OuterEdge\StructuredData\Plugin\StripReviewSummary();
    $renderer = new \Magento\Review\Block\Product\ReviewRenderer();
    $link = <<<'HTML'
<a href="#review-form" @click.prevent="$dispatch('open-reviews'), show = false">Write a review</a>
HTML;

    $cases = [
        'empty' => ['', ''],
        'whitespace' => [" \n\t", " \n\t"],
        'Hyva link without microdata' => [$link, $link],
        'microdata and Alpine' => [
            <<<'HTML'
<div itemscope itemtype="https://schema.org/Review"><a itemprop='name' href="#review-form" @click.prevent="$dispatch('open-reviews'), show = false">Write a review</a></div>
HTML,
            <<<'HTML'
<div  ><a  href="#review-form" @click.prevent="$dispatch('open-reviews'), show = false">Write a review</a></div>
HTML,
        ],
        'case, value forms, whitespace and similar names' => [
            "<div\tITEMSCOPE  ItemProp = 'a > b'\nitemtype=thing data-itemprop=keep itemproperty=keep ITEMPROP=\"\" itemscope = unquoted></div>",
            "<div\t  \n data-itemprop=keep itemproperty=keep  ></div>",
        ],
        'literal text, comments, and quoted expressions' => [
            <<<'HTML'
<div itemprop="name" x-data="{ text: 'itemprop=thing <span itemscope>' }">itemprop="name" <!-- <b itemtype="x"> --><span data-itemprop="itemprop">text</span></div>
HTML,
            <<<'HTML'
<div  x-data="{ text: 'itemprop=thing <span itemscope>' }">itemprop="name" <!-- <b itemtype="x"> --><span data-itemprop="itemprop">text</span></div>
HTML,
        ],
        'raw text and RCDATA' => [
            '<script>let s = "<b itemprop=foo>";</script><style>.x:after{content:"<b itemscope>"}</style><textarea><i itemtype=x></textarea><p itemprop=x>ok</p>',
            '<script>let s = "<b itemprop=foo>";</script><style>.x:after{content:"<b itemscope>"}</style><textarea><i itemtype=x></textarea><p >ok</p>',
        ],
        'ASCII case folding for raw text' => [
            '<SCRIPT>const text="<b itemprop=x>";</SCRIPT><p ITEMPROP=x>ok</p>',
            '<SCRIPT>const text="<b itemprop=x>";</SCRIPT><p >ok</p>',
        ],
        'unquoted slash belongs to value' => ['<p itemtype=x/>text</p>', '<p >text</p>'],
        'boolean before self closing marker' => ['<br itemprop/>', '<br />'],
        'unsafe unfinished quote' => ['<p itemprop=x><a title="unterminated>', '<p itemprop=x><a title="unterminated>'],
        'unsafe unfinished comment' => ['<p itemprop=x><!-- unfinished', '<p itemprop=x><!-- unfinished'],
        'unsafe alternate comment end' => ['<p itemprop=x><!-- hi --!><b itemprop=y>', '<p itemprop=x><!-- hi --!><b itemprop=y>'],
        'unsafe malformed attribute' => ['<p itemprop=x title="a"itemtype=y>', '<p itemprop=x title="a"itemtype=y>'],
        'unsafe script escaped state' => ['<p itemprop=x><script><!--<script></script><b itemprop=y></script>', '<p itemprop=x><script><!--<script></script><b itemprop=y></script>'],
        'unsafe foreign content' => ['<p itemprop=x><svg><script/><a itemprop=y></a></svg>', '<p itemprop=x><svg><script/><a itemprop=y></a></svg>'],
        'unsafe frameset context' => ['<p itemprop=x><frameset><plaintext></frameset><html itemprop=x>', '<p itemprop=x><frameset><plaintext></frameset><html itemprop=x>'],
        'unsafe select context' => ['<p itemprop=x><select><style><option itemprop=y></select>', '<p itemprop=x><select><style><option itemprop=y></select>'],
        'unsafe declaration' => ['<p itemprop=x><!DOCTYPE html>', '<p itemprop=x><!DOCTYPE html>'],
        'many comments' => [str_repeat('<!---->', 10000) . '<p itemprop=x>ok</p>', str_repeat('<!---->', 10000) . '<p >ok</p>'],
    ];

    $failures = 0;
    foreach ($cases as $name => [$input, $expected]) {
        $actual = $plugin->afterGetReviewsSummaryHtml($renderer, $input);
        if ($actual !== $expected) {
            $failures++;
            fwrite(STDERR, $name . " failed\nExpected: " . var_export($expected, true) . "\nActual:   " . var_export($actual, true) . "\n");
        }
    }
    if ($failures > 0) {
        exit(1);
    }
    fwrite(STDOUT, count($cases) . " regression cases passed\n");
}
