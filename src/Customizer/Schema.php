<?php

declare(strict_types=1);

namespace Xtf\Customizer;

/**
 * Database schema definitions for XTF Customizer tables.
 *
 * Provides CREATE TABLE SQL for the two Tier 2 persistence tables:
 * - xtf_preferences: per-user theme preference storage
 * - xtf_design_tokens: per-theme design token overrides
 */
final class Schema
{
    /**
     * SQL to create the preferences table.
     *
     * Stores per-user, per-theme preference key/value pairs.
     * Composite primary key on (uid, theme_id, pref_key).
     */
    public static function preferencesTableSql(string $prefix = ''): string
    {
        return <<<SQL
            CREATE TABLE IF NOT EXISTS {$prefix}xtf_preferences (
                uid INT NOT NULL DEFAULT 0,
                theme_id VARCHAR(64) NOT NULL,
                pref_key VARCHAR(64) NOT NULL,
                pref_value TEXT NOT NULL DEFAULT '',
                PRIMARY KEY (uid, theme_id, pref_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            SQL;
    }

    /**
     * SQL to create the design tokens table.
     *
     * Stores per-theme design token overrides (colors, spacing, fonts, etc.).
     * Unique constraint on (theme_id, token_key).
     */
    public static function designTokensTableSql(string $prefix = ''): string
    {
        return <<<SQL
            CREATE TABLE IF NOT EXISTS {$prefix}xtf_design_tokens (
                id INT AUTO_INCREMENT,
                theme_id VARCHAR(64) NOT NULL,
                token_key VARCHAR(128) NOT NULL,
                token_value VARCHAR(255) NOT NULL DEFAULT '',
                PRIMARY KEY (id),
                UNIQUE KEY idx_theme_token (theme_id, token_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            SQL;
    }
}
