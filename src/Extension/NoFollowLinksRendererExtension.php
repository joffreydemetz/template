<?php

declare(strict_types=1);

namespace JDZ\Template\Extension;

/**
 * Renderer extension
 *
 * Opens the mailto: and tel: links in a new window and marks them nofollow; every
 * other anchor, and the rest of the body, is returned byte-identical.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class NoFollowLinksRendererExtension extends RendererExtension
{
    /**
     * Rewrites the mailto: and tel: anchors of the body (see noFollowLinks()).
     */
    public function render(string $body): string
    {
        return $this->noFollowLinks($body);
    }

    /**
     * Rewrites the mailto: and tel: anchors of an HTML body.
     *
     * An anchor changes only when its href, trimmed, starts with `mailto:` or `tel:`
     * (any case) followed by at least one character. Its target becomes `_blank` (an
     * existing one is replaced) and `nofollow` joins the words of its rel (`noopener` is
     * kept); a missing attribute is added at the end. The other attributes are kept
     * in their order; every attribute is written back double-quoted (a `"` in a value
     * as `&quot;`, a boolean attribute bare), the link content is untouched. Every other
     * anchor is returned byte-identical. On a PCRE failure (backtrack limit on a very
     * large body) the body is returned unchanged.
     */
    protected function noFollowLinks(string $body): string
    {
        $result = preg_replace_callback('/<a\s((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>(.*)<\/a>/isU', function (array $m): string {
            $attrs = $this->parseTagAttributes($m[1]);
            $href = $this->findAttribute($attrs, 'href');

            // only mailto: and tel: links change, every other anchor is left as written
            if (null === $href || true === $attrs[$href] || !preg_match('/^(?:mailto|tel):./i', trim($attrs[$href], " \n\r\t\v\0\f"))) {
                return $m[0];
            }

            $attrs[$this->findAttribute($attrs, 'target') ?? 'target'] = '_blank';
            $rel = $this->findAttribute($attrs, 'rel') ?? 'rel';
            $attrs[$rel] = $this->withNoFollow($attrs[$rel] ?? '');

            return '<a' . $this->mergeTagAttributes($attrs) . '>' . $m[2] . '</a>';
        }, $body);

        // null on a PCRE failure (backtrack limit on a very large body): the body is left as is
        return $result ?? $body;
    }

    /**
     * @return array<string, string|true> attribute values as written (entities kept), true for a boolean attribute
     */
    private function parseTagAttributes(string $string): array
    {
        $list = [];

        preg_match_all('/([^\s"\'>\/=]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?/', $string, $matches, \PREG_SET_ORDER | \PREG_UNMATCHED_AS_NULL);

        foreach ($matches as $match) {
            $list[(string) $match[1]] = $match[2] ?? $match[3] ?? $match[4] ?? true;
        }

        return $list;
    }

    /**
     * @param array<string, string|true> $attrs
     */
    private function findAttribute(array $attrs, string $name): ?string
    {
        foreach (array_keys($attrs) as $key) {
            if (0 === strcasecmp((string) $key, $name)) {
                return (string) $key;
            }
        }

        return null;
    }

    /**
     * The words of a rel attribute, `nofollow` added when it is not one of them.
     */
    private function withNoFollow(string|true $rel): string
    {
        $rel = true === $rel ? '' : trim($rel, " \n\r\t\v\0\f");

        return preg_match('/(?:^|\s)nofollow(?:\s|$)/i', $rel) ? $rel : ltrim($rel . ' nofollow');
    }

    /**
     * @param array<string, string|true> $attrs
     */
    private function mergeTagAttributes(array $attrs): string
    {
        $html = '';
        foreach ($attrs as $key => $value) {
            $html .= ' ' . $key;
            if (true !== $value) {
                $html .= '="' . str_replace('"', '&quot;', $value) . '"';
            }
        }

        return $html;
    }
}
