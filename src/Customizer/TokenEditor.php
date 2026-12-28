<?php

declare(strict_types=1);

namespace Xtf\Customizer;

use Xtf\Asset\DesignTokenRegistry;
use Xtf\Logging\ErrorLogger;

/**
 * Manages design token overrides in the xtf_design_tokens table.
 *
 * Provides CRUD operations for per-theme token overrides and feeds
 * them into a DesignTokenRegistry for CSS custom property generation.
 */
final class TokenEditor
{
    private string $table;

    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly string $themeId,
    ) {
        $this->table = $this->db->prefix('xtf_design_tokens');
    }

    /**
     * Load all token overrides for the current theme.
     *
     * @return array<string, string> token_key => token_value
     */
    public function loadOverrides(): array
    {
        try {
            $sql = sprintf(
                "SELECT token_key, token_value FROM %s WHERE theme_id = %s",
                $this->table,
                $this->db->quote($this->themeId),
            );

            $result = $this->db->query($sql);

            if ($result === false) {
                return [];
            }

            $overrides = [];

            while (($row = $this->db->fetchArray($result)) !== false) {
                /** @var array{token_key: string, token_value: string} $row */
                $overrides[$row['token_key']] = $row['token_value'];
            }

            $this->db->freeRecordSet($result);

            return $overrides;
        } catch (\RuntimeException | \PDOException $e) {
            ErrorLogger::log($e, 'TokenEditor::loadOverrides');
            return [];
        }
    }

    /**
     * Save (upsert) a single token override.
     */
    public function saveOverride(string $key, string $value): void
    {
        // Upsert on the UNIQUE (theme_id, token_key). INSERT ... ON DUPLICATE
        // KEY UPDATE (not REPLACE INTO): REPLACE would delete+reinsert and
        // therefore burn a fresh AUTO_INCREMENT `id` on every token edit; this
        // updates in place and keeps the row identity stable. G-15b.
        $sql = sprintf(
            "INSERT INTO %s (theme_id, token_key, token_value) VALUES (%s, %s, %s)"
            . " ON DUPLICATE KEY UPDATE token_value = VALUES(token_value)",
            $this->table,
            $this->db->quote($this->themeId),
            $this->db->quote($key),
            $this->db->quote($value),
        );

        $this->db->exec($sql);
    }

    /**
     * Delete a single token override.
     */
    public function deleteOverride(string $key): void
    {
        $sql = sprintf(
            "DELETE FROM %s WHERE theme_id = %s AND token_key = %s",
            $this->table,
            $this->db->quote($this->themeId),
            $this->db->quote($key),
        );

        $this->db->exec($sql);
    }

    /**
     * Delete all token overrides for the current theme.
     */
    public function resetAll(): void
    {
        $sql = sprintf(
            "DELETE FROM %s WHERE theme_id = %s",
            $this->table,
            $this->db->quote($this->themeId),
        );

        $this->db->exec($sql);
    }

    /**
     * Load all overrides and apply them to a DesignTokenRegistry.
     */
    public function applyToRegistry(DesignTokenRegistry $registry): void
    {
        $overrides = $this->loadOverrides();

        foreach ($overrides as $key => $value) {
            $registry->override($key, $value);
        }
    }
}
