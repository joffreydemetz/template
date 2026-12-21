# Upgrade Guide

## From 1.x to 2.0.0

2.0.0 requires **PHP 8.5**. Until you move, stay on `^1.1`: 1.1.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `1.1` branch.

### Requirements

- PHP 8.5 or later.
- jdz/data 3.0.
- PHPUnit 13 for the package's own tests.

### Changed

- Every method declares its return type. The fluent ones return `static`: `TwigRenderer::loadTwig()` and `addTwigExtension()`, `TemplateData::append()`, `pushToArray()` and `addTypeClass()`, `ViewData::addJsTranslations()` and `addJsTranslation()`, `MetasData::append()`, `sets()`, `set()`, `def()` and `erase()`. `MetasData::get()` declares `mixed`. A subclass that overrides one must declare the same type.
- `MergeAttributesTwigExtension::getFunctions()` declares `: array`.
- Every file declares `strict_types=1`. `TemplateData` offsets must be strings: `$data[0]` throws a `TypeError` (1.x converts the int to `'0'`).
