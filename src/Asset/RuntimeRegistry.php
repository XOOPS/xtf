<?php

declare(strict_types=1);

namespace Xtf\Asset;

/**
 * Deduped, dependency-ordered, fingerprinted JS runtime tag emitter.
 *
 * A module never `<script>`s its own copy of a shared runtime — it declares a
 * need by handle via require(), and XTF resolves every module's requests into
 * exactly ONE ordered, deduplicated <script> set. This kills the "#1 ecosystem
 * failure" seen across ~200-module XOOPS installs: version drift from modules
 * bundling private Alpine/jQuery copies, each pinned to a different version.
 *
 * Load-order note: `alpine-morph` and `alpine-ajax` must register their
 * plugins BEFORE Alpine core initializes — hence `alpine` depends on
 * `alpine-ajax`, which depends on `alpine-morph`. All three (and htmx) are
 * `defer`, and resolve() always emits dependencies before their dependents,
 * so getting this wrong is structurally impossible rather than a convention
 * modules must remember. Getting the order wrong is otherwise a silent
 * plugin-registration failure, not a fatal error — hence the emphasis here.
 */
final class RuntimeRegistry
{
    /** handle => ['file' => relative path under libs, 'deps' => list<string>, 'defer' => bool] */
    private const DEFAULT_MAP = [
        'alpine-morph' => ['file' => 'Frameworks/alpine/morph.min.js',       'deps' => [],               'defer' => true],
        'alpine-ajax'  => ['file' => 'Frameworks/alpine/alpine-ajax.min.js', 'deps' => ['alpine-morph'], 'defer' => true],
        'alpine'       => ['file' => 'Frameworks/alpine/alpine.min.js',      'deps' => ['alpine-ajax'],  'defer' => true],
        'htmx'         => ['file' => 'Frameworks/htmx/htmx.min.js',          'deps' => [],               'defer' => true],
    ];

    /** @var array<string, array{file:string, deps:list<string>, defer:bool}> */
    private array $map;

    /** @var array<string, true> */
    private array $requested = [];

    /** @param array<string, array{file:string, deps:list<string>, defer:bool}>|null $map */
    public function __construct(?array $map = null)
    {
        $this->map = $map ?? self::DEFAULT_MAP;
    }

    /**
     * Declare a runtime need (idempotent — safe to call from every module that wants it).
     *
     * @throws \InvalidArgumentException if the handle is not in the map.
     */
    public function require(string $handle): void
    {
        if (!isset($this->map[$handle])) {
            throw new \InvalidArgumentException("Unknown runtime '{$handle}'");
        }

        $this->requested[$handle] = true;
    }

    /**
     * Resolve all requested handles into a deduplicated, dependency-ordered list
     * (dependencies always appear before their dependents).
     *
     * @return list<string>
     * @throws \LogicException if the dependency graph contains a cycle.
     */
    public function resolve(): array
    {
        $resolved = [];
        $visiting = [];

        foreach (array_keys($this->requested) as $handle) {
            $this->visit($handle, $resolved, $visiting);
        }

        return array_keys($resolved);
    }

    /**
     * @param array<string, true> $resolved keyed accumulator, preserves insertion order
     * @param array<string, true> $visiting cycle-detection guard for the current DFS path
     */
    private function visit(string $handle, array &$resolved, array &$visiting): void
    {
        if (isset($resolved[$handle])) {
            return;
        }

        if (isset($visiting[$handle])) {
            throw new \LogicException("Cyclic runtime dependency detected at '{$handle}'");
        }

        $visiting[$handle] = true;

        foreach ($this->map[$handle]['deps'] as $dep) {
            $this->visit($dep, $resolved, $visiting);
        }

        unset($visiting[$handle]);
        $resolved[$handle] = true;
    }

    /**
     * Render <script> tags for all resolved runtimes, in dependency order.
     *
     * @param string $libsBaseUrl e.g. "/xoops_lib" — prefixed to each file
     * @param null|callable(string):string $fingerprint maps a relative file to a
     *        cache-bust token; default is no query string. Injectable for tests
     *        and real filemtime()/content-hash use in production.
     */
    public function renderTags(string $libsBaseUrl, ?callable $fingerprint = null): string
    {
        $handles = $this->resolve();

        if ($handles === []) {
            return '';
        }

        $tags = [];

        foreach ($handles as $handle) {
            $def = $this->map[$handle];
            $src = rtrim($libsBaseUrl, '/') . '/' . $def['file'];

            $fp = $fingerprint !== null ? $fingerprint($def['file']) : '';
            if ($fp !== '') {
                $src .= '?v=' . rawurlencode($fp);
            }

            $tags[] = '<script ' . ($def['defer'] ? 'defer ' : '') . 'src="' . htmlspecialchars($src, ENT_QUOTES) . '"></script>';
        }

        return implode("\n", $tags);
    }
}
