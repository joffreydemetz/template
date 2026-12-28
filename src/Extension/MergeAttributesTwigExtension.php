<?php

declare(strict_types=1);

namespace JDZ\Template\Extension;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Twig extension
 *
 * Adds the `mergeHtmlAttributes()` function, which renders an array of HTML attributes.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class MergeAttributesTwigExtension extends AbstractExtension
{
    /**
     * An HTML attribute name: no white space, quote, `<`, `>`, `/`, `=` nor control character.
     */
    private const string NAME = '/^[^\s"\'<>\/=\x00-\x1F\x7F]+$/';

    /**
     * The attributes whose value is the word `true` or `false`; the others are on when present.
     */
    private const string WORDS = '/^(?:(?:aria|data)-.*|contenteditable|draggable|spellcheck|writingsuggestions)$/i';

    /**
     * Registers the `mergeHtmlAttributes(attrs)` function (see merge()), its output marked safe for HTML.
     *
     * @return list<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('mergeHtmlAttributes', [self::class, 'merge'], ['is_safe' => ['html']]),
        ];
    }

    /**
     * Renders an array (any other non-empty value is cast to one) as ` name="value"`
     * pairs, with a leading space, or '' when there is none:
     * - a name that is no valid HTML attribute name (empty, white space, quotes, `<`,
     *   `>`, `/`, `=` or a control character) is dropped;
     * - an array value keeps its scalar and Stringable items, duplicates removed, joined
     *   with spaces; an empty result drops the attribute;
     * - `true` is a bare attribute (`disabled`) and `false` leaves it out, except where the
     *   word is the value: `aria-*`, `data-*`, `contenteditable`, `draggable`, `spellcheck`
     *   and `writingsuggestions`;
     * - null and '' are an empty value, anything else (0 and '0' included) is trimmed;
     * - values are HTML-escaped, both quotes included, without double-encoding the
     *   entities already there.
     */
    public static function merge(mixed $attrs): string
    {
        if (empty($attrs)) {
            return '';
        }

        $html = '';
        foreach ((array) $attrs as $name => $value) {
            $name = (string) $name;

            if (!preg_match(self::NAME, $name)) {
                continue;
            }

            if (is_array($value)) {
                $value = array_filter($value, fn(mixed $item): bool => is_scalar($item) || $item instanceof \Stringable);
                $value = implode(' ', array_unique(array_map(strval(...), $value)));
                if ('' === $value) {
                    continue;
                }
            }

            if (is_bool($value)) {
                if (!preg_match(self::WORDS, $name)) {
                    $html .= $value ? ' ' . $name : '';
                    continue;
                }
                $value = $value ? 'true' : 'false';
            }

            // the entities already there are kept: the stored values carry &amp; and the like,
            // which must not turn into a visible "&amp;"
            $html .= ' ' . $name . '="' . htmlspecialchars(trim((string) $value, " \n\r\t\v\0\f"), \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8', false) . '"';
        }

        return $html;
    }
}
