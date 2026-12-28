<?php

declare(strict_types=1);

namespace Xtf\Logging;

/**
 * Lightweight error logging callback for graceful-degradation catch blocks.
 *
 * By default no handler is registered and errors are silently ignored
 * (preserving backward-compatible graceful degradation). Integrators can
 * wire a PSR-3 logger, Monolog, or any other handler at boot time:
 *
 *     ErrorLogger::setHandler(function (\Throwable $e, string $ctx): void {
 *         $logger->warning($ctx . ': ' . $e->getMessage(), ['exception' => $e]);
 *     });
 */
final class ErrorLogger
{
    /** @var (callable(\Throwable, string): void)|null */
    private static $handler = null;

    /**
     * Register an error handler callback.
     *
     * @param callable(\Throwable, string): void $handler
     */
    public static function setHandler(callable $handler): void
    {
        self::$handler = $handler;
    }

    /**
     * Log an exception with optional context string.
     *
     * If no handler is registered the call is a no-op (graceful degradation).
     */
    public static function log(\Throwable $e, string $context = ''): void
    {
        if (self::$handler !== null) {
            (self::$handler)($e, $context);
        }
    }

    /**
     * Remove the current handler (useful in tests).
     */
    public static function reset(): void
    {
        self::$handler = null;
    }
}
