<?php

declare(strict_types=1);

namespace Xtf\Dashboard;

use Xtf\Logging\ErrorLogger;

/**
 * Aggregates dashboard statistics from XOOPS database.
 *
 * All query methods gracefully return zeroed/empty results when
 * no database connection is available ($db is null).
 */
final class DashboardService
{
    private readonly SystemInfoCollector $sysInfo;

    public function __construct(
        private readonly ?\XoopsDatabase $db = null,
    ) {
        $this->sysInfo = new SystemInfoCollector();
    }

    /**
     * Get enhanced user statistics.
     *
     * @return array{total_users: int, new_users_30d: int, active_users: int}
     */
    public function getEnhancedStats(): array
    {
        if ($this->db === null) {
            return ['total_users' => 0, 'new_users_30d' => 0, 'active_users' => 0];
        }

        $total = 0;
        $new30d = 0;
        $active = 0;

        // Total users
        $result = $this->query('SELECT COUNT(*) AS cnt FROM ' . $this->prefix('users'));
        if ($result !== false) {
            $row = $this->fetchArray($result);
            $total = ($row !== false) ? self::toInt($row['cnt'] ?? 0) : 0;
            $this->freeResult($result);
        }

        // New users in last 30 days
        $threshold = time() - (30 * 86400);
        $result = $this->query(
            'SELECT COUNT(*) AS cnt FROM ' . $this->prefix('users')
            . ' WHERE user_regdate > ' . $threshold
        );
        if ($result !== false) {
            $row = $this->fetchArray($result);
            $new30d = ($row !== false) ? self::toInt($row['cnt'] ?? 0) : 0;
            $this->freeResult($result);
        }

        // Active users (last_login in past 30 days)
        $result = $this->query(
            'SELECT COUNT(*) AS cnt FROM ' . $this->prefix('users')
            . ' WHERE last_login > ' . $threshold
        );
        if ($result !== false) {
            $row = $this->fetchArray($result);
            $active = ($row !== false) ? self::toInt($row['cnt'] ?? 0) : 0;
            $this->freeResult($result);
        }

        return ['total_users' => $total, 'new_users_30d' => $new30d, 'active_users' => $active];
    }

    /**
     * Get module installation statistics.
     *
     * @return array{active: int, total: int, inactive: int}
     */
    public function getModuleStats(): array
    {
        if ($this->db === null) {
            return ['active' => 0, 'total' => 0, 'inactive' => 0];
        }

        $total = 0;
        $active = 0;

        $result = $this->query('SELECT COUNT(*) AS cnt FROM ' . $this->prefix('modules'));
        if ($result !== false) {
            $row = $this->fetchArray($result);
            $total = ($row !== false) ? self::toInt($row['cnt'] ?? 0) : 0;
            $this->freeResult($result);
        }

        $result = $this->query(
            'SELECT COUNT(*) AS cnt FROM ' . $this->prefix('modules') . ' WHERE isactive = 1'
        );
        if ($result !== false) {
            $row = $this->fetchArray($result);
            $active = ($row !== false) ? self::toInt($row['cnt'] ?? 0) : 0;
            $this->freeResult($result);
        }

        return ['active' => $active, 'total' => $total, 'inactive' => $total - $active];
    }

    /**
     * Get user registration chart data grouped by month.
     *
     * @return list<array{month: string, count: int}>
     */
    public function getUserChartData(int $months = 6): array
    {
        if ($this->db === null) {
            return [];
        }

        $data = [];
        $now = time();

        for ($i = $months - 1; $i >= 0; $i--) {
            $monthStart = (int) strtotime("-{$i} months", $now);
            $monthEnd = ($i === 0) ? $now : (int) strtotime('-' . ($i - 1) . ' months', $now);
            $label = date('M Y', $monthStart);

            $result = $this->query(
                'SELECT COUNT(*) AS cnt FROM ' . $this->prefix('users')
                . ' WHERE user_regdate >= ' . $monthStart
                . ' AND user_regdate < ' . $monthEnd
            );

            $count = 0;
            if ($result !== false) {
                $row = $this->fetchArray($result);
                $count = ($row !== false) ? self::toInt($row['cnt'] ?? 0) : 0;
                $this->freeResult($result);
            }

            $data[] = ['month' => $label, 'count' => $count];
        }

        return $data;
    }

    /**
     * Get group membership statistics.
     *
     * @return list<array{name: string, count: int}>
     */
    public function getGroupStats(): array
    {
        if ($this->db === null) {
            return [];
        }

        $data = [];
        $result = $this->query(
            'SELECT g.name, COUNT(gu.uid) AS cnt'
            . ' FROM ' . $this->prefix('groups') . ' g'
            . ' LEFT JOIN ' . $this->prefix('groups_users_link') . ' gu'
            . ' ON g.groupid = gu.groupid'
            . ' GROUP BY g.groupid, g.name'
            . ' ORDER BY cnt DESC'
        );

        if ($result !== false) {
            while (($row = $this->fetchArray($result)) !== false) {
                $data[] = [
                    'name'  => self::toString($row['name'] ?? ''),
                    'count' => self::toInt($row['cnt'] ?? 0),
                ];
            }
            $this->freeResult($result);
        }

        return $data;
    }

    /**
     * Get content statistics across known content tables.
     *
     * Checks for common XOOPS content module tables (publisher, newbb, etc.).
     *
     * @return list<array{table: string, count: int}>
     */
    public function getContentStats(): array
    {
        if ($this->db === null) {
            return [];
        }

        $knownTables = [
            'publisher_items'    => 'Publisher Articles',
            'newbb_posts'        => 'Forum Posts',
            'newbb_topics'       => 'Forum Topics',
            'xmfblog_posts'      => 'Blog Posts',
            'smartsection_items' => 'SmartSection Items',
            'news_stories'       => 'News Stories',
        ];

        // Build a set of existing tables for fast lookup.
        // XOOPS query() only allows SELECT, so use INFORMATION_SCHEMA.
        $existingTables = [];
        $dbNameRaw = defined('XOOPS_DB_NAME') ? constant('XOOPS_DB_NAME') : '';
        $dbName = is_string($dbNameRaw) ? $dbNameRaw : '';
        if ($dbName !== '') {
            $result = $this->query(
                "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES"
                . " WHERE TABLE_SCHEMA = '" . addslashes($dbName) . "'"
            );
            if ($result !== false) {
                while (($row = $this->fetchArray($result)) !== false) {
                    $existingTables[self::toString($row['TABLE_NAME'] ?? '')] = true;
                }
                $this->freeResult($result);
            }
        }

        $data = [];
        foreach ($knownTables as $table => $label) {
            $prefixed = $this->prefix($table);

            // Skip tables that don't exist (module not installed)
            if (!isset($existingTables[$prefixed])) {
                continue;
            }

            $result = $this->query('SELECT COUNT(*) AS cnt FROM ' . $prefixed);
            if ($result !== false) {
                $row = $this->fetchArray($result);
                if ($row !== false) {
                    $data[] = ['table' => $label, 'count' => self::toInt($row['cnt'] ?? 0)];
                }
                $this->freeResult($result);
            }
        }

        return $data;
    }

    /**
     * Get combined system information including MySQL version.
     *
     * @return array<string, string|int>
     */
    public function getSystemInfo(): array
    {
        $info = $this->sysInfo->collect();

        $mysqlVersion = 'N/A';
        if ($this->db !== null) {
            $result = $this->query('SELECT VERSION() AS ver');
            if ($result !== false) {
                $row = $this->fetchArray($result);
                if ($row !== false && isset($row['ver'])) {
                    $mysqlVersion = self::toString($row['ver']);
                }
                $this->freeResult($result);
            }
        }

        $info['mysql_version'] = $mysqlVersion;

        return $info;
    }

    /**
     * Execute a query on the database connection.
     *
     * @return mixed Result resource or false on failure
     */
    private function query(string $sql): mixed
    {
        if ($this->db === null) {
            return false;
        }

        try {
            return $this->db->query($sql);
        } catch (\RuntimeException | \PDOException $e) {
            ErrorLogger::log($e, 'DashboardService::query');
            return false;
        }
    }

    /**
     * Fetch an associative array from a result set.
     *
     * @return array<string, mixed>|false
     */
    private function fetchArray(mixed $result): array|false
    {
        if ($this->db === null) {
            return false;
        }

        try {
            /** @var array<string, mixed>|false */
            return $this->db->fetchArray($result);
        } catch (\RuntimeException | \PDOException $e) {
            ErrorLogger::log($e, 'DashboardService::fetchArray');
            return false;
        }
    }

    /**
     * Free a result set.
     */
    private function freeResult(mixed $result): void
    {
        if ($this->db !== null) {
            try {
                $this->db->freeRecordSet($result);
            } catch (\RuntimeException | \PDOException $e) {
                ErrorLogger::log($e, 'DashboardService::freeResult');
            }
        }
    }

    /**
     * Get the prefixed table name.
     */
    private function prefix(string $table): string
    {
        if ($this->db === null) {
            return $table;
        }

        try {
            return $this->db->prefix($table);
        } catch (\RuntimeException | \PDOException $e) {
            ErrorLogger::log($e, 'DashboardService::prefix');
            return $table;
        }
    }

    /**
     * Safely convert a mixed value to int.
     */
    private static function toInt(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }
        if (is_numeric($value)) {
            return (int) $value;
        }

        return 0;
    }

    /**
     * Safely convert a mixed value to string.
     */
    private static function toString(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }
        if (is_scalar($value) || $value instanceof \Stringable) {
            return (string) $value;
        }

        return '';
    }
}
