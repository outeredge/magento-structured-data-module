<?php

namespace OuterEdge\StructuredData\Plugin;

use Magento\Review\Block\Product\ReviewRenderer;

class StripReviewSummary
{
    public function afterGetReviewsSummaryHtml(ReviewRenderer $subject, $result)
    {
        $length = strlen($result);
        if ($length === 0 || strpos($result, "\0") !== false) {
            return $result;
        }

        $removals = [];
        $position = 0;
        $whitespace = " \t\n\r\f";
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $rawTextElements = ['script', 'style', 'title', 'textarea', 'xmp', 'iframe', 'noembed', 'noframes'];

        while (($start = strpos($result, '<', $position)) !== false) {
            if (substr($result, $start, 4) === '<!--') {
                $end = strpos($result, '-->', $start + 4);
                if ($end === false || strpos(substr($result, $start + 4, $end - $start - 4), '--!>') !== false
                    || substr($result, $start, 5) === '<!-->' || substr($result, $start, 6) === '<!--->') {
                    return $result;
                }
                $position = $end + 3;
                continue;
            }

            if (substr($result, $start, 2) === '</') {
                if (!preg_match('~\G</[a-zA-Z][a-zA-Z0-9:._-]*[\x09\x0a\x0c\x0d ]*>~', $result, $match, 0, $start)) {
                    return $result;
                }
                $position = $start + strlen($match[0]);
                continue;
            }

            if ($start + 1 >= $length) {
                break;
            }
            if ($result[$start + 1] === '!' || $result[$start + 1] === '?') {
                return $result;
            }
            if (!preg_match('~\G<([a-zA-Z][a-zA-Z0-9:._-]*)~', $result, $match, 0, $start)) {
                $position = $start + 1;
                continue;
            }

            $tag = strtr($match[1], $uppercase, $lowercase);
            // These contexts can change how subsequent tags are tokenized.
            if (in_array($tag, ['svg', 'math', 'noscript', 'select', 'frameset'], true)) {
                return $result;
            }
            $position = $start + strlen($match[0]);
            $selfClosing = false;
            while (true) {
                $beforeWhitespace = $position;
                while ($position < $length && str_contains($whitespace, $result[$position])) {
                    $position++;
                }
                if ($position >= $length) {
                    return $result;
                }
                if ($result[$position] === '>') {
                    $position++;
                    break;
                }
                if (substr($result, $position, 2) === '/>') {
                    $position += 2;
                    $selfClosing = true;
                    break;
                }
                if ($position === $beforeWhitespace) {
                    return $result;
                }

                $attributeStart = $position;
                while ($position < $length && !str_contains($whitespace . "\"'<>/=`", $result[$position])) {
                    $position++;
                }
                if ($position === $attributeStart) {
                    return $result;
                }
                $name = strtr(substr($result, $attributeStart, $position - $attributeStart), $uppercase, $lowercase);
                $attributeEnd = $position;
                while ($position < $length && str_contains($whitespace, $result[$position])) {
                    $position++;
                }
                if ($position < $length && $result[$position] === '=') {
                    $position++;
                    while ($position < $length && str_contains($whitespace, $result[$position])) {
                        $position++;
                    }
                    if ($position >= $length) {
                        return $result;
                    }
                    if ($result[$position] === '"' || $result[$position] === "'") {
                        $quote = $result[$position++];
                        $end = strpos($result, $quote, $position);
                        if ($end === false) {
                            return $result;
                        }
                        $position = $end + 1;
                    } else {
                        $valueStart = $position;
                        while ($position < $length && !str_contains($whitespace . '>', $result[$position])) {
                            if (str_contains("\"'<=`", $result[$position])) {
                                return $result;
                            }
                            $position++;
                        }
                        if ($position === $valueStart) {
                            return $result;
                        }
                    }
                    $attributeEnd = $position;
                } else {
                    $position = $attributeEnd;
                }

                if (in_array($name, ['itemprop', 'itemscope', 'itemtype'], true)) {
                    $removals[] = [$attributeStart, $attributeEnd];
                }
            }

            if ($tag === 'plaintext') {
                break;
            }
            if (in_array($tag, $rawTextElements, true)) {
                if ($selfClosing) {
                    return $result;
                }
                $rawEnd = $length;
                $search = $position;
                while ($search < $length) {
                    $found = preg_match('~</([a-zA-Z]+)(?=[\x09\x0a\x0c\x0d />])~', $result, $match, PREG_OFFSET_CAPTURE, $search);
                    if ($found === false) {
                        return $result;
                    }
                    if (!$found) {
                        break;
                    }
                    if (strtr($match[1][0], $uppercase, $lowercase) === $tag) {
                        $rawEnd = $match[0][1];
                        break;
                    }
                    $search = $match[0][1] + strlen($match[0][0]);
                }
                // Script escaped/double-escaped states need a full HTML tokenizer.
                if ($tag === 'script' && strpos(substr($result, $position, $rawEnd - $position), '<!--') !== false) {
                    return $result;
                }
                $position = $rawEnd;
            }
        }

        $output = '';
        $position = 0;
        foreach ($removals as [$start, $end]) {
            $output .= substr($result, $position, $start - $position);
            $position = $end;
        }
        return $output . substr($result, $position);
    }
}
