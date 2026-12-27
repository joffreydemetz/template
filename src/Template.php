<?php

namespace JDZ\Template;

use JDZ\Template\Contract\TemplateInterface;

/**
 * Base page template: a name, a theme, body classes and the data handed to the view.
 *
 * Subclasses fill the data in loadData() and loadBodyClass(); load() then builds the
 * `bodyclass` data key.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
abstract class Template implements TemplateInterface
{
    /** Template name; derived from the class name when none is given */
    public string $name;
    /** Data handed to the view */
    public TemplateData $data;
    /** @var string[] Body classes, joined into the `bodyclass` data key by load() */
    protected array $bodyClasses;
    /** Theme; adds a `theme-<theme>` body class, empty for none */
    public string $theme = '';

    /**
     * @param string|null $name Template name; null or empty derives it from the class name (see parseName())
     * @param TemplateData|array<string, mixed>|null $data Template data, or an array set into a new TemplateData
     * @param string[] $bodyClasses Initial body classes
     */
    public function __construct(?string $name = null, TemplateData|array|null $data = null, array $bodyClasses = [])
    {
        $this->name = $this->parseName($name);
        $this->bodyClasses = $bodyClasses;

        if ($data instanceof TemplateData) {
            $this->data = $data;
        } else {
            $this->data = new TemplateData();

            if ($data) {
                $this->data->sets($data);
            }
        }
    }

    /**
     * Returns the template name.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Sets the theme; load() adds a `theme-<theme>` body class for it.
     *
     * @return static
     */
    public function setTheme(string $theme): static
    {
        $this->theme = $theme;
        return $this;
    }

    /**
     * Returns the theme.
     *
     * After load(), a template with no theme set holds its name as theme, except the
     * `main` template.
     */
    public function getTheme(): string
    {
        return $this->theme;
    }

    /**
     * Replaces the template data.
     *
     * @return static
     */
    public function setData(TemplateData $data): static
    {
        $this->data = $data;
        return $this;
    }

    /**
     * Returns the template data.
     */
    public function getData(): TemplateData
    {
        return $this->data;
    }

    /**
     * Replaces the body classes.
     *
     * @param string[] $bodyClasses
     * @return static
     */
    public function setBodyClasses(array $bodyClasses): static
    {
        $this->bodyClasses = $bodyClasses;
        return $this;
    }

    /**
     * Returns the body classes; after load(), the final list.
     *
     * @return string[]
     */
    public function getBodyClasses(): array
    {
        return $this->bodyClasses;
    }

    /**
     * Loads the template data and builds the `bodyclass` data key.
     *
     * Runs loadData() and loadBodyClass(), then builds the body classes:
     * - the `typeClass` data entries, deduplicated, go in front of the body classes,
     *   and the `typeClass` key is erased from the data;
     * - with no theme set, the template name becomes the theme, except for `main`;
     * - a theme puts `theme-<theme>` in front;
     * - duplicates are removed (the last occurrence is kept) and blank entries dropped.
     * The classes are joined with a space into the `bodyclass` data key. The theme and
     * body class properties keep the computed values.
     *
     * @return static
     */
    public function load(): static
    {
        $this->loadData();
        $this->loadBodyClass();

        if ($typeClass = $this->data->get('typeClass')) {
            $typeClass = array_reverse($typeClass);
            $typeClass = array_unique($typeClass);
            foreach ($typeClass as $class) {
                array_unshift($this->bodyClasses, $class);
            }
        }
        $this->data->erase('typeClass');

        if ('' === $this->theme && 'main' !== $this->name) {
            $this->theme = $this->name;
        }

        if ($this->theme) {
            array_unshift($this->bodyClasses, 'theme-' . $this->theme);
        }

        if ($this->bodyClasses) {
            $this->bodyClasses = array_reverse($this->bodyClasses);
            $this->bodyClasses = array_unique($this->bodyClasses);
            $this->bodyClasses = array_reverse($this->bodyClasses);
        }

        $this->bodyClasses = array_filter($this->bodyClasses, fn($el) => '' !== trim((string) $el, " \n\r\t\v\0\f"));

        $this->data->set('bodyclass', implode(' ', $this->bodyClasses));

        return $this;
    }

    /**
     * Hook run first by load(), to fill the template data. Does nothing by default.
     */
    protected function loadData(): void {}

    /**
     * Hook run by load() after loadData(), to add body classes (in the property or as
     * `typeClass` data). Does nothing by default.
     */
    protected function loadBodyClass(): void {}

    /**
     * Returns the given name or, when it is null or falsy ('', '0'), the short class
     * name with its first letter lowercased (`HomePage` gives `homePage`).
     */
    protected function parseName(?string $name): string
    {
        if (!$name) {
            $path = explode('\\', static::class);
            $name = lcfirst(array_pop($path));
        }

        return $name;
    }
}
