<?php

declare(strict_types=1);

namespace JDZ\Template;

use JDZ\Utils\Data as jData;

/**
 * Template Data
 *
 * A JDZ\Utils\Data store (dot-notation paths) with array access, starting with an
 * empty `typeClass` list.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class TemplateData extends jData implements \ArrayAccess
{
    /**
     * Starts the data with an empty `typeClass` list.
     */
    public function __construct()
    {
        $this->data['typeClass'] = [];
    }

    /**
     * Same as has(): true when the path holds a non-null value.
     *
     * @param string|int $path Dot-notation path
     */
    public function offsetExists(mixed $path): bool
    {
        return $this->has(self::path($path));
    }

    /**
     * Same as get(): the value at the path, null when it is missing.
     *
     * @param string|int $path Dot-notation path
     */
    public function offsetGet(mixed $path): mixed
    {
        return $this->get(self::path($path));
    }

    /**
     * Same as set(): stores the value at the path.
     *
     * There is no append form: `$data[] = $value` throws an InvalidArgumentException.
     *
     * @param string|int|null $path Dot-notation path; null comes from `$data[] = $value`
     * @throws \InvalidArgumentException On `$data[] = $value` (no path)
     */
    public function offsetSet(mixed $path, mixed $value): void
    {
        if (null === $path) {
            throw new \InvalidArgumentException('TemplateData has no append form: $data[] = $value needs a key');
        }

        $this->set(self::path($path), $value);
    }

    /**
     * Same as erase(): removes the value at the path.
     *
     * @param string|int $path Dot-notation path
     */
    public function offsetUnset(mixed $path): void
    {
        $this->erase(self::path($path));
    }

    /**
     * Merges an array into the data with array_replace_recursive().
     *
     * Nested arrays are merged key by key; keys are used as is, not split on dots.
     *
     * @param array<string, mixed> $data
     */
    public function append(array $data): static
    {
        $this->data = array_replace_recursive($this->data, $data);
        return $this;
    }

    /**
     * Adds a value to the array held at a top-level key.
     *
     * The key is used as is, not as a dot path. A missing or empty entry (a falsy
     * scalar such as '' or 0 included) starts as a new array. Without $key the value is
     * appended; with one it is stored at that key, replacing any value there.
     *
     * @param string $var Top-level data key
     * @param mixed $value Value to add
     * @param string|int|null $key Key in the array, null to append
     * @throws \RuntimeException When the entry holds a non-empty value that is not an array
     */
    public function pushToArray(string $var, mixed $value, string|int|null $key = null): static
    {
        if (empty($this->data[$var])) {
            $this->data[$var] = [];
        } elseif (!is_array($this->data[$var])) {
            throw new \RuntimeException('TemplateData::pushToArray needs data[var] to be an array');
        }

        // without a key the value is appended (it used to be dropped)
        if (null === $key) {
            $this->data[$var][] = $value;
        } else {
            $this->data[$var][$key] = $value;
        }

        return $this;
    }

    /**
     * Adds a class to the `typeClass` list, which Template::load() turns into body
     * classes; a class already listed is not added again.
     */
    public function addTypeClass(string $typeClass): static
    {
        // Template::load() erases the list: start a new one
        if (!isset($this->data['typeClass']) || !is_array($this->data['typeClass'])) {
            $this->data['typeClass'] = [];
        }

        if (!in_array($typeClass, $this->data['typeClass'], true)) {
            $this->data['typeClass'][] = $typeClass;
        }
        return $this;
    }

    /**
     * A template may use any key: `$data[0]` is the path '0', a null key is ''.
     */
    private static function path(mixed $path): string
    {
        return \is_scalar($path) ? (string) $path : '';
    }
}
