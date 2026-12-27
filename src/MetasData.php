<?php

namespace JDZ\Template;

/**
 * Metas Data
 *
 * A flat key/value store of page metas; keys are used as is, not split on dots.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class MetasData
{
    /** @var array<string, mixed> Metas by key */
    public array $data = [];

    /**
     * Merges an array into the metas with array_replace_recursive().
     *
     * @param array<string, mixed> $data
     * @return static
     */
    public function append(array $data)
    {
        $this->data = array_replace_recursive($this->data, $data);
        return $this;
    }

    /**
     * Sets several metas through set().
     *
     * @param array<string, mixed> $properties
     * @return static
     */
    public function sets(array $properties)
    {
        foreach ($properties as $key => $value) {
            $this->set($key, $value);
        }
        return $this;
    }

    /**
     * Sets a meta, replacing any previous value.
     *
     * @return static
     */
    public function set(string $key, mixed $value)
    {
        $this->data[$key] = $value;
        return $this;
    }

    /**
     * Returns a meta, or $default when it is missing or null.
     *
     * @return mixed
     */
    public function get(string $key, mixed $default = null)
    {
        if ($this->has($key)) {
            return $this->data[$key];
        }

        return $default;
    }

    /**
     * Makes sure a meta is set: a missing or null meta gets $default cast to a string,
     * a set one is kept.
     *
     * @param string|int|float|bool|\Stringable|null $default
     * @return static
     */
    public function def(string $key, $default = '')
    {
        $value = $this->get($key, (string) $default);
        $this->set($key, $value);
        return $this;
    }

    /**
     * True when the meta is set and not null.
     */
    public function has(string $key): bool
    {
        if (isset($this->data[$key])) {
            return true;
        }

        return false;
    }

    /**
     * Removes a meta, a meta holding null included.
     *
     * @return static
     */
    public function erase(string $key)
    {
        if (array_key_exists($key, $this->data)) {
            unset($this->data[$key]);
        }

        return $this;
    }

    /**
     * Returns all the metas.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->data;
    }
}
