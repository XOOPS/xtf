<?php

declare(strict_types=1);

namespace Xtf\Preferences;

use Xtf\Contracts\PreferencesProviderInterface;

/**
 * Cookie-based preferences backend.
 *
 * Reads from $_COOKIE (with prefix) for browser-set values.
 * Falls back to an internal array for values set during the current request
 * (since setcookie() only takes effect on the next HTTP response).
 */
final class CookieProvider implements PreferencesProviderInterface
{
    /** @var array<string, mixed> Local store for current-request writes */
    private array $local = [];

    private readonly CookiePolicy $policy;
    private readonly CookieWriterInterface $writer;

    public function __construct(
        private readonly string $prefix = 'xtf_',
        ?CookiePolicy $policy = null,
        ?CookieWriterInterface $writer = null,
    ) {
        if (preg_match('/\A[A-Za-z0-9_]+\z/', $prefix) !== 1) {
            throw new \InvalidArgumentException('Cookie prefix contains invalid characters.');
        }
        $this->policy = $policy ?? new CookiePolicy();
        $this->writer = $writer ?? new NativeCookieWriter();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->assertKey($key);
        // Local overrides take precedence over $_COOKIE
        if (array_key_exists($key, $this->local)) {
            return $this->local[$key];
        }

        $cookieKey = $this->prefix . $key;

        if (isset($_COOKIE[$cookieKey])) {
            return $_COOKIE[$cookieKey];
        }

        return $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->assertKey($key);
        $this->local[$key] = $value;

        // Attempt to set the actual cookie (silently fails in CLI / headers-already-sent)
        $cookieKey = $this->prefix . $key;
        if (is_string($value)) {
            $stringValue = $value;
        } elseif (is_int($value) || is_float($value) || $value instanceof \Stringable) {
            $stringValue = (string) $value;
        } elseif (is_bool($value)) {
            $stringValue = $value ? '1' : '0';
        } else {
            $stringValue = '';
        }

        // @codeCoverageIgnoreStart
        if (!headers_sent()) {
            $this->writer->write($cookieKey, $stringValue, $this->policy->options(time()));
        }
        // @codeCoverageIgnoreEnd
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $result = [];

        // Collect from $_COOKIE superglobal (prefix-filtered)
        $prefixLen = strlen($this->prefix);

        foreach ($_COOKIE as $cookieKey => $cookieValue) {
            if (!is_string($cookieKey)) {
                continue;
            }

            if (str_starts_with($cookieKey, $this->prefix)) {
                $key = substr($cookieKey, $prefixLen);
                $result[$key] = $cookieValue;
            }
        }

        // Local overrides win
        foreach ($this->local as $key => $value) {
            $result[$key] = $value;
        }

        return $result;
    }

    public function has(string $key): bool
    {
        $this->assertKey($key);
        if (array_key_exists($key, $this->local)) {
            return true;
        }

        return isset($_COOKIE[$this->prefix . $key]);
    }

    private function assertKey(string $key): void
    {
        if (preg_match('/\A[A-Za-z0-9_]+\z/', $key) !== 1) {
            throw new \InvalidArgumentException('Cookie preference key contains invalid characters.');
        }
    }
}
