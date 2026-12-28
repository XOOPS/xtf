<?php

declare(strict_types=1);

namespace Xtf\Contracts;

/**
 * Key-value preferences storage for theme configuration.
 *
 * Implementations may back this with database, cookies,
 * session, or in-memory storage.
 */
interface PreferencesProviderInterface
{
    /** Retrieve a preference value, returning $default if not set. */
    public function get(string $key, mixed $default = null): mixed;

    /** Store a preference value. */
    public function set(string $key, mixed $value): void;

    /**
     * Return all stored preferences.
     *
     * @return array<string, mixed>
     */
    public function all(): array;

    /** Check whether a preference key exists. */
    public function has(string $key): bool;
}
