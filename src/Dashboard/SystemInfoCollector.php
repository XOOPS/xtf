<?php

declare(strict_types=1);

namespace Xtf\Dashboard;

/**
 * Gathers PHP/server environment information for dashboard display.
 */
final class SystemInfoCollector
{
    /**
     * Collect system environment information.
     *
     * @return array{
     *     php_version: string,
     *     os: string,
     *     memory_limit: string,
     *     upload_max_filesize: string,
     *     max_execution_time: string,
     *     server_software: string,
     *     sapi: string,
     *     extensions: int
     * }
     */
    public function collect(): array
    {
        $serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? 'CLI';

        return [
            'php_version'        => phpversion(),
            'os'                 => PHP_OS,
            'memory_limit'       => (string) ini_get('memory_limit'),
            'upload_max_filesize' => (string) ini_get('upload_max_filesize'),
            'max_execution_time' => (string) ini_get('max_execution_time'),
            'server_software'    => is_string($serverSoftware) ? $serverSoftware : 'CLI',
            'sapi'               => (string) php_sapi_name(),
            'extensions'         => count(get_loaded_extensions()),
        ];
    }
}
