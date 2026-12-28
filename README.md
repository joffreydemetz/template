# jdz/template

Template rendering infrastructure with Twig support — the rendering layer extracted from the jizy-framework: page template classes that assemble the view data and body classes, a Twig renderer with layout fallbacks, and post-render extensions.

## Installation

```bash
composer require jdz/template
```

## Requirements

- PHP 8.5 or higher (tested on 8.5 and 8.6); on PHP 8.2 to 8.4, use `^1.1`
- jdz/data ^3.0
- twig/twig ^3.32.1

## Usage

```php
use JDZ\Template\Template;
use JDZ\Template\TwigRenderer;
use JDZ\Template\Extension\MergeAttributesTwigExtension;

class HomeTemplate extends Template
{
    protected function loadData(): void
    {
        $this->data['title'] = 'Welcome Home';
        $this->data['typeClass'] = ['type-page', 'type-home'];
    }

    protected function loadBodyClass(): void
    {
        $this->bodyClasses[] = 'page-home';
    }
}

$template = (new HomeTemplate())->setTheme('dark')->load();
// $template->getData()['bodyclass'] === 'theme-dark type-page type-home page-home'

$renderer = new TwigRenderer(debug: false);
$renderer->layoutPath = __DIR__ . '/templates';
$renderer->viewLayouts = ['home', 'page'];   // tries views/home.tmpl, then views/page.tmpl
$renderer->data = $template->getData()->all();
$renderer->loadTwig();
$renderer->addTwigExtension(new MergeAttributesTwigExtension());

echo $renderer->render();
```

## Classes

Namespace `JDZ\Template\`.

| Class | Description |
|-------|-------------|
| `Template` | Abstract page template (implements `Contract\TemplateInterface`). Override `loadData()` and `loadBodyClass()`; `load()` merges the `typeClass` entries and `theme-<theme>` into the `bodyclass` data key. The name defaults to the class short name (lcfirst), and the theme to the name unless it is `main`. |
| `TemplateData` | The template's data bag: `JDZ\Utils\Data` with `ArrayAccess`, `append()`, `pushToArray()`, `addTypeClass()`. |
| `ViewData` | `JDZ\Utils\Data` for a view, with `addJsTranslation()` / `addJsTranslations()` (stored under `i18n`). |
| `MetasData` | Page metadata bag (title, description, Open Graph…): `set()`, `sets()`, `append()`, `get()`, `def()`, `has()`, `erase()`, `all()`. |
| `TwigRenderer` | `new TwigRenderer(bool $debug = false, ?string $cacheDir = null)`; set `layoutPath`, `viewLayouts`, `data` (and optionally `timezone`), then `loadTwig()`, `addTwigExtension()`, `render()`. Views are resolved as `<layoutPath>/views/<layout>.tmpl`, first match wins. |
| `Extension\MergeAttributesTwigExtension` | Twig function `mergeHtmlAttributes(attrs)` — renders an attribute map as ` key="value"` pairs. An array value is joined with spaces, duplicates removed (`class`, `rel`…); every value is HTML-escaped (`ENT_QUOTES`, without re-encoding entities already in it); `true` is a bare attribute (`disabled`) and `false` leaves it out, except where the word is the value (`aria-*`, `data-*`, `contenteditable`, `draggable`, `spellcheck`, `writingsuggestions`); a key that is not an HTML attribute name is dropped. |
| `Extension\RendererExtension` | Post-render hook (`Contract\RendererExtensionInterface::render(string $body): string`); the base class returns the body unchanged. |
| `Extension\NoFollowLinksRendererExtension` | Post-render pass over `mailto:` and `tel:` links: it sets `target="_blank"` (replacing a `target` already there), adds `nofollow` to the `rel`, and keeps the link's other attributes, written double-quoted. Every other anchor is left byte-identical; external links do not get `nofollow`. |

## Examples

Runnable samples in `examples/`:

- `01-basic-template.php` — a concrete template, body classes and themes
- `02-metas-data.php` — `MetasData` for page metadata
- `03-template-view-data.php` — `TemplateData` and `ViewData`
- `04-twig-renderer.php` — `TwigRenderer`, layout fallbacks and a Twig extension (uses `examples/templates/views/page.tmpl`)
- `05-renderer-extensions.php` — post-processing the rendered HTML

## Testing

```bash
composer test
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md); [UPGRADE.md](UPGRADE.md) to move from 1.x to 2.0.0.

## License

MIT — see the LICENSE file.
