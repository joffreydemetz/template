# Changelog

## 2.0.0 — 2026-12-28

Requires PHP 8.5 (tested on 8.5 and 8.6), `jdz/data ^3.0` and `twig/twig ^3.32.1`, the release that fixes Twig's latest advisories. Read [UPGRADE.md](UPGRADE.md) before moving from 1.x.

- `mergeHtmlAttributes()` writes `true` as a bare attribute (`disabled`) and leaves a `false` one out. It wrote `disabled="false"`, which disables the field: a boolean attribute is on when present. The word stays in `aria-*`, `data-*`, `contenteditable`, `draggable`, `spellcheck` and `writingsuggestions`. PHP code can call it as `MergeAttributesTwigExtension::merge()`.
- `NoFollowLinksRendererExtension` adds `nofollow` to the `rel` of a `mailto:` or `tel:` link; it replaced it, so `noopener` was lost.
- Every method declares its return type and every file `strict_types=1`. What the bags accept does not change: a `TemplateData` offset that is an int, a numeric meta key, a translation given as a number.
- `Template::$name`, `$data`, `$theme`, `TwigRenderer::$layout` and `MetasData::$data` are read-only from outside.
- Removed: `TwigRenderer::$layoutFolder` and `$template`, which nothing read, and `MergeAttributesTwigExtension::getName()`, which Twig 3 does not call.
- PHPUnit 13.

## 1.1.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 2.0.0 changes.

- `NoFollowLinksRendererExtension` only touches `mailto:` and `tel:` links; every other anchor is left byte-identical. It used to rebuild every `<a>` of the page from its double-quoted attributes only: a single-quoted `href` became `#`, unquoted (`data-id=5`) and boolean (`download`) attributes were dropped, and an anchor without `href` got `href="#"`.
- On a `mailto:` or `tel:` link it keeps every attribute form (a single-quoted or unquoted value is written double-quoted, a `"` in it as `&quot;`; a boolean attribute stays bare), matches the scheme without case and with spaces around the `href`, handles a link text that spans lines and a `>` inside a quoted attribute value (it cut the tag), and keeps a link text of `0` (it was emptied). A double-quoted link gives the same output as 1.0.4.
- A PCRE failure on a very large body (backtrack limit) returns the body unchanged; it was a `TypeError` and the page failed to render.
- `mergeHtmlAttributes()` drops a key that is not an HTML attribute name (empty, white space, quotes, `<`, `>`, `/`, `=` or a control character), since the result is marked safe HTML; it joins an array value for any attribute (`rel`…), not only `class` (it was a `TypeError`); `0` and `'0'` are written as `"0"` (`tabindex => 0` gave `tabindex=""`, and an array joining to `'0'` dropped the attribute).
- `TemplateData::addTypeClass()` after `Template::load()` starts a new list (it was a `TypeError`: `load()` erases it); `$data[] = $x` throws an `InvalidArgumentException` that says a key is needed (it was a `TypeError`).
- `MetasData::erase()` removes a meta holding `null` too.
- A body class or attribute value of white space is trimmed the same way on every PHP version: `trim()` is given the form feed explicitly (PHP 8.6 added it to the default list).
- `TwigRenderer` skips a layout name that contains a NUL byte (PHP 8.6 `file_exists()` throws a `ValueError` on it).
- composer.json: keywords. PHPUnit fails on a deprecation.
- Docblocks on the public API. README: what the link pass does and does not do; the changelog moved to this file.

## 1.0.4 — 2026-12-18

- **Security**: requires `twig/twig ^3.31.1`; earlier 3.x releases can skip autoescaping for a variable named like a macro import alias of another scope (CVE-2026-133771, fixed in 3.31.0).

## 1.0.3 — 2026-10-11

- `mergeHtmlAttributes()` HTML-escapes every attribute value (a `"` used to become `\"`, which HTML does not read: the attribute ended there); entities already in a value are kept.

## 1.0.2 — 2026-10-10

- `TemplateData::pushToArray()` without a key appends the value (it was dropped).

## 1.0.1 — 2026-10-03

- Test fix.

## 1.0.0 — 2026-07-06

- First release: the rendering layer extracted from jizy-framework.
