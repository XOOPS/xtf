<?php

declare(strict_types=1);

namespace Xtf\Customizer;

use Xtf\Contracts\PreferencesProviderInterface;
use Xtf\Logging\ErrorLogger;

/**
 * Database-backed preferences provider with user/site-wide cascade.
 *
 * Resolution order for get()/has():
 * 1. User-specific row (uid = $this->uid) if uid > 0
 * 2. Site-wide row (uid = 0) as fallback
 * 3. $default parameter
 *
 * Uses the `xtf_preferences` table (composite PK: uid, theme_id, pref_key).
 */
final class DatabaseProvider implements PreferencesProviderInterface
{
    private readonly string $table;

    /**
     * @param \XoopsDatabase $db      XoopsDatabase instance
     * @param string         $themeId Theme identifier to scope preferences
     * @param int            $uid     User ID (0 = site-wide only, >0 = user + site-wide cascade)
     */
    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly string $themeId,
        private readonly int $uid = 0,
    ) {
        $this->table = $this->db->prefix('xtf_preferences');
    }

    public function get(string $key, mixed $default = null): mixed
    {
        // 1. If uid > 0, try user-specific row first
        if ($this->uid > 0) {
            $value = $this->fetchValue($key, $this->uid);
            if ($value !== null) {
                return $value;
            }
        }

        // 2. Try site-wide row (uid = 0)
        $value = $this->fetchValue($key, 0);
        if ($value !== null) {
            return $value;
        }

        // 3. Return default
        return $default;
    }

    public function set(string $key, mixed $value): void
    {
        $stringValue = $this->toStringValue($value);
        $quotedValue = $this->db->quote($stringValue);
        $quotedTheme = $this->db->quote($this->themeId);
        $quotedKey = $this->db->quote($key);

        // Upsert on the (uid, theme_id, pref_key) primary key. INSERT ... ON
        // DUPLICATE KEY UPDATE is preferred over REPLACE INTO: it updates in
        // place rather than delete+insert (no cascade/trigger churn, and it
        // never disturbs AUTO_INCREMENT sequencing on related tables). G-15b.
        $sql = sprintf(
            'INSERT INTO %s (uid, theme_id, pref_key, pref_value) VALUES (%d, %s, %s, %s)'
            . ' ON DUPLICATE KEY UPDATE pref_value = VALUES(pref_value)',
            $this->table,
            $this->uid,
            $quotedTheme,
            $quotedKey,
            $quotedValue,
        );

        try {
            $this->db->exec($sql);
        } catch (\RuntimeException | \PDOException $e) {
            ErrorLogger::log($e, 'DatabaseProvider::set');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $result = [];

        // 1. Load site-wide preferences (uid = 0)
        $siteRows = $this->fetchAll(0);
        foreach ($siteRows as $row) {
            $result[$row['pref_key']] = $row['pref_value'];
        }

        // 2. Overlay user preferences if uid > 0
        if ($this->uid > 0) {
            $userRows = $this->fetchAll($this->uid);
            foreach ($userRows as $row) {
                $result[$row['pref_key']] = $row['pref_value'];
            }
        }

        return $result;
    }

    public function has(string $key): bool
    {
        // Check user row first (if uid > 0)
        if ($this->uid > 0 && $this->fetchValue($key, $this->uid) !== null) {
            return true;
        }

        // Check site-wide row
        return $this->fetchValue($key, 0) !== null;
    }

    /**
     * Fetch a single preference value from the database.
     */
    private function fetchValue(string $key, int $uid): ?string
    {
        $quotedTheme = $this->db->quote($this->themeId);
        $quotedKey = $this->db->quote($key);

        $sql = sprintf(
            'SELECT pref_value FROM %s WHERE uid = %d AND theme_id = %s AND pref_key = %s',
            $this->table,
            $uid,
            $quotedTheme,
            $quotedKey,
        );

        try {
            $result = $this->db->query($sql);
            if ($result === false) {
                return null;
            }

            $row = $this->db->fetchArray($result);
            $this->db->freeRecordSet($result);

            if ($row !== false && isset($row['pref_value']) && is_scalar($row['pref_value'])) {
                return (string) $row['pref_value'];
            }
        } catch (\RuntimeException | \PDOException $e) {
            ErrorLogger::log($e, 'DatabaseProvider::fetchValue');
        }

        return null;
    }

    /**
     * Fetch all preference rows for a specific uid.
     *
     * @return list<array{pref_key: string, pref_value: string}>
     */
    private function fetchAll(int $uid): array
    {
        $quotedTheme = $this->db->quote($this->themeId);

        $sql = sprintf(
            'SELECT pref_key, pref_value FROM %s WHERE uid = %d AND theme_id = %s',
            $this->table,
            $uid,
            $quotedTheme,
        );

        $rows = [];

        try {
            $result = $this->db->query($sql);
            if ($result === false) {
                return [];
            }

            while (($row = $this->db->fetchArray($result)) !== false) {
                /** @var array{pref_key: string, pref_value: string} $row */
                $rows[] = $row;
            }

            $this->db->freeRecordSet($result);
        } catch (\RuntimeException | \PDOException $e) {
            ErrorLogger::log($e, 'DatabaseProvider::fetchAll');
        }

        return $rows;
    }

    /**
     * Convert a mixed value to a string for database storage.
     */
    private function toStringValue(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value) || $value instanceof \Stringable) {
            return (string) $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return '';
    }
}
