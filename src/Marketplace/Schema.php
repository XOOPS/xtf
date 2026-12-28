<?php

declare(strict_types=1);

namespace Xtf\Marketplace;

/**
 * Database schema definitions for XTF Marketplace tables.
 *
 * Provides CREATE TABLE SQL for the slot-widget placement table:
 * - xtf_slot_widgets: per-theme widget placements within layout slots
 */
final class Schema
{
    /**
     * SQL to create the slot_widgets table.
     *
     * Stores per-theme widget placements within layout slots,
     * including widget props (JSON), variant selection, and sort order.
     * Indexed on (theme_id, slot_name, sort_order) for efficient slot queries.
     */
    public static function slotWidgetsTableSql(string $prefix = ''): string
    {
        return <<<SQL
            CREATE TABLE IF NOT EXISTS {$prefix}xtf_slot_widgets (
                id INT AUTO_INCREMENT,
                theme_id VARCHAR(64) NOT NULL,
                slot_name VARCHAR(64) NOT NULL,
                widget_name VARCHAR(128) NOT NULL,
                widget_props JSON DEFAULT NULL,
                widget_variant VARCHAR(64) DEFAULT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                KEY idx_theme_slot (theme_id, slot_name, sort_order)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            SQL;
    }
}
