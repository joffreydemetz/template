<?php

namespace JDZ\Template\Extension;

use Twig\Extension\AbstractExtension as TwigAbstractExtension;

/**
 * Twig extension
 *
 * Adds the `mergeHtmlAttributes()` function, which renders an array of HTML attributes.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class MergeAttributesTwigExtension extends TwigAbstractExtension
{
    /**
     * Returns the extension name.
     *
     * @return string
     */
    public function getName()
    {
        return 'jdz.mergeAttributes';
    }

    /**
     * Registers the `mergeHtmlAttributes(attrs)` function, its output marked safe for HTML.
     *
     * The function renders an array (any other non-empty value is cast to one) as
     * ` name="value"` pairs, with a leading space, or '' when there is none:
     * - a name that is no valid HTML attribute name (empty, white space, quotes, `<`,
     *   `>`, `/`, `=` or a control character) is dropped;
     * - an array value keeps its scalar and Stringable items, duplicates removed, joined
     *   with spaces; an empty result drops the attribute;
     * - `true` and `false` become "true" and "false", null and '' an empty value,
     *   anything else (0 and '0' included) is trimmed;
     * - values are HTML-escaped, both quotes included, without double-encoding the
     *   entities already there.
     *
     * @return list<\Twig\TwigFunction>
     */
    public function getFunctions()
    {
        return [
            new \Twig\TwigFunction('mergeHtmlAttributes', function ($attrs) {
                if (!empty($attrs)) {
                    $attrs = (array) $attrs;

                    $attributes = [];
                    foreach ($attrs as $key => $value) {
                        $key = (string) $key;

                        // not an HTML attribute name (empty, white space, quotes, <, >, /, = or a control character): dropped
                        if (!\preg_match('/^[^\s"\'<>\/=\x00-\x1F\x7F]+$/', $key)) {
                            continue;
                        }

                        // an array value is joined for any attribute (class, rel…), duplicates removed
                        if (\is_array($value)) {
                            $value = \array_filter($value, fn($item) => \is_scalar($item) || $item instanceof \Stringable);
                            $value = \array_unique(\array_map('strval', $value));
                            $value = implode(' ', $value);
                            if ('' === $value) {
                                continue;
                            }
                        }

                        if (true === $value) {
                            $value = 'true';
                        } elseif (false === $value) {
                            $value = 'false';
                        } elseif (null !== $value && '' !== $value) {
                            // 0 and '0' are values too; explicit list: PHP 8.6 trim() strips \f by default, 8.2-8.5 did not
                            $value = trim((string) $value, " \n\r\t\v\0\f");
                        } else {
                            $value = '';
                        }

                        // HTML-escaped (D15: a quote used to become \", which is no escape in
                        // HTML); entities already in the value are kept, the stored values
                        // carry &amp; and the like and must not turn into a visible "&amp;"
                        $value = \htmlspecialchars((string) $value, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8', false);

                        $attributes[] = $key . '="' . $value . '"';
                    }

                    $attrs = implode(' ', $attributes);
                    if ('' !== $attrs) {
                        return ' ' . $attrs;
                    }
                }

                return '';
            }, ['is_safe' => ['html']]),
        ];
    }
}
