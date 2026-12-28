# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.1`: it runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `1.1` branch.

### Requirements

- PHP 8.5 or later.
- jdz/data 3.0 and Twig 3.32.1.

### Removed

| 1.x | 2.0.0 |
|---|---|
| `$renderer->layoutFolder = …` | delete the line: it was never read |
| `TwigRenderer::$template` (protected) | the same |
| `MergeAttributesTwigExtension::getName()` | nothing: Twig 3 does not call it |

### Changed

- **Booleans in `mergeHtmlAttributes()`.** `['disabled' => true, 'hidden' => false]` gives ` disabled`; it gave ` disabled="true" hidden="false"`, and an element with `hidden="false"` is hidden. In `aria-*`, `data-*`, `contenteditable`, `draggable`, `spellcheck` and `writingsuggestions` the word is the value and stays. If a script or a stylesheet reads another attribute as `"true"`, give it the string `'true'`.
- **`rel` on `mailto:` and `tel:` links**: `nofollow` is added to the words already there.
- **Read-only from outside**: `Template::$name`, `$data` and `$theme` (use the constructor, `setData()`, `setTheme()`), `MetasData::$data` (`sets()`, `append()`), `TwigRenderer::$layout` (`viewLayouts`). The renderer's settings (`layoutPath`, `viewLayouts`, `data`, `timezone`, `cacheDir`) are still set directly.
- **Return types.** The fluent methods return `static`: `TwigRenderer::loadTwig()` and `addTwigExtension()`, `TemplateData::append()`, `pushToArray()` and `addTypeClass()`, `ViewData::addJsTranslations()` and `addJsTranslation()`, `MetasData::append()`, `sets()`, `set()`, `def()` and `erase()`. `MetasData::get()` declares `mixed`, `MergeAttributesTwigExtension::getFunctions()` `array`. A subclass that overrides one must declare the same type.
- `addTwigExtension()` takes a `Twig\Extension\ExtensionInterface`.

The announced `TypeError` on `$data[0]` did not happen: an int offset is still read as its string.

### Unchanged, on purpose

- Twig's debug extension is always registered: `dump()` in a template prints nothing when `debug` is off, instead of being a syntax error.
