<?php

namespace OuterEdge\StructuredData\Plugin;

use Magento\Review\Block\Product\ReviewRenderer;

/**
 * Removes microdata attributes from the review summary so they do not duplicate
 * or conflict with the aggregateRating emitted in this module's JSON-LD.
 *
 * Only the itemprop/itemscope/itemtype attributes are removed; the rest of the
 * markup is returned byte-for-byte. The HTML is deliberately not parsed and
 * reserialised, as DOMDocument drops attributes it cannot parse (for example
 * Alpine's @click shorthand) and alters encoding and structure.
 */
class StripReviewSummary
{
    private const MICRODATA_ATTRIBUTES = ['itemprop', 'itemscope', 'itemtype'];

    /**
     * Matches a start tag, skipping over quoted attribute values so that a ">"
     * inside a value (e.g. an Alpine expression) does not end the tag.
     */
    private const START_TAG_PATTERN = '~<([a-zA-Z][^\s/>]*)((?:"[^"]*"|\'[^\']*\'|[^\'">])*)>~';

    /**
     * Matches consecutive attributes from the start of the tag's attribute
     * string. Anchoring with \G stops at the first thing that is not a
     * well-formed attribute, so text inside malformed values is never touched.
     */
    private const ATTRIBUTE_PATTERN = '~\G(\s+)([^\s"\'>/=]+)(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?~';

    /**
     * Strip microdata attributes from the rendered review summary.
     *
     * @param ReviewRenderer $subject
     * @param mixed $result
     * @return mixed
     */
    public function afterGetReviewsSummaryHtml(ReviewRenderer $subject, $result)
    {
        if (!is_string($result) || !preg_match('~item(?:prop|scope|type)~i', $result)) {
            return $result;
        }

        $stripped = preg_replace_callback(
            self::START_TAG_PATTERN,
            fn (array $tag) => '<' . $tag[1] . $this->stripAttributes($tag[2]) . '>',
            $result
        );

        return $stripped ?? $result;
    }

    /**
     * Remove microdata attributes from a start tag's attribute string.
     *
     * @param string $attributes
     * @return string
     */
    private function stripAttributes(string $attributes): string
    {
        $stripped = preg_replace_callback(
            self::ATTRIBUTE_PATTERN,
            fn (array $attribute) => in_array(strtolower($attribute[2]), self::MICRODATA_ATTRIBUTES, true)
                ? ''
                : $attribute[0],
            $attributes
        );

        return $stripped ?? $attributes;
    }
}
