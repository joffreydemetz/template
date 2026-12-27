<?php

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
     * @param array<int|string, string|null> $translations
     * @return static
     */
    public function addJsTranslations(array $translations)
    {
        foreach ($translations as $key => $value) {
            if (is_int($key)) {
                $this->addJsTranslation($value);
            } else {
                $this->addJsTranslation($key, $value);
            }
        }
        return $this;
    }

    /**
     * Sets the JavaScript translation `i18n[<key>]`, replacing any previous one.
     *
     * The key is used as is, not split on dots.
     *
     * @return static
     */
    public function addJsTranslation(string $key, ?string $value = null)
    {
        $this->data['i18n'][$key] = $value;
        return $this;
    }
}
