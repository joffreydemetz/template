<?php

declare(strict_types=1);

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
    public protected(set) array $data = [];

    /**
     * Merges an array into the metas with array_replace_recursive().
     *
     * @param array<string, mixed> $data
     */
    public function append(array $data): static
    {
        $this->data = array_replace_recursive($this->data, $data);
        return $this;
    }

    /**
     * Sets several metas through set().
     *
     * @param array<string, mixed> $properties
     */
    public function sets(array $properties): static
    {
        foreach ($properties as $key => $value) {
            $this->set((string) $key, $value);
        }
        return $this;
    }

    /**
     * Sets a meta, replacing any previous value.
     */
    public function set(string $key, mixed $value): static
    {
        $this->data[$key] = $value;
        return $this;
    }

    /**
     * Returns a meta, or $default when it is missing or null.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    /**
     * Makes sure a meta is set: a missing or null meta gets $default cast to a string,
     * a set one is kept.
     */
    public function def(string $key, string|int|float|bool|\Stringable|null $default = ''): static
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
        return isset($this->data[$key]);
    }

    /**
     * Removes a meta, a meta holding null included.
     */
    public function erase(string $key): static
    {
        unset($this->data[$key]);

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
