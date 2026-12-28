<?php

declare(strict_types=1);

namespace JDZ\Template;

use JDZ\Utils\Data;

/**
 * View Data
 *
 * A JDZ\Utils\Data store with helpers for the JavaScript translations kept under the
 * `i18n` key.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ViewData extends Data
{
    /**
     * Adds several JavaScript translations through addJsTranslation().
     *
     * A string key adds that key with its value; an int key adds the value as a
     * translation key with a null text.
     *
     * @param array<int|string, string|int|float|bool|\Stringable|null> $translations
     */
    public function addJsTranslations(array $translations): static
    {
        foreach ($translations as $key => $value) {
            if (is_int($key)) {
                $this->addJsTranslation((string) $value);
            } else {
                $this->addJsTranslation($key, $value);
            }
        }
        return $this;
    }

    /**
     * Sets the JavaScript translation `i18n[<key>]`, replacing any previous one.
     *
     * The key is used as is, not split on dots; the text is kept as a string, or null.
     */
    public function addJsTranslation(string $key, string|int|float|bool|\Stringable|null $value = null): static
    {
        $this->data['i18n'][$key] = null === $value ? null : (string) $value;
        return $this;
    }
}
