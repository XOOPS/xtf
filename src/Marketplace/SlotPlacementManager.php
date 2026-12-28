<?php

declare(strict_types=1);

namespace Xtf\Marketplace;

/**
 * CRUD manager for widget-to-slot assignments in the xtf_slot_widgets table.
 *
 * Handles placing widgets into layout slots, reordering, updating props/variant,
 * and removing placements. All operations are scoped to a specific theme_id.
 */
final class SlotPlacementManager
{
    private string $table;

    public function __construct(
        private readonly \XoopsDatabase $db,
        private readonly string $themeId,
    ) {
        $this->table = $this->db->prefix('xtf_slot_widgets');
    }

    public function getThemeId(): string
    {
        return $this->themeId;
    }

    /**
     * Place a widget into a slot.
     *
     * @param array<string, mixed> $props Widget configuration props (stored as JSON)
     * @return int The insert ID, or 0 on failure
     */
    public function placeWidget(
        string $slotName,
        string $widgetName,
        array $props = [],
        ?string $variant = null,
        int $sortOrder = 0,
    ): int {
        $encoded = json_encode($props);
        $propsJson = $props !== [] && is_string($encoded) ? $this->db->quote($encoded) : 'NULL';
        $variantSql = $variant !== null ? $this->db->quote($variant) : 'NULL';

        $sql = sprintf(
            'INSERT INTO %s (theme_id, slot_name, widget_name, widget_props, widget_variant, sort_order)'
            . ' VALUES (%s, %s, %s, %s, %s, %d)',
            $this->table,
            $this->db->quote($this->themeId),
            $this->db->quote($slotName),
            $this->db->quote($widgetName),
            $propsJson,
            $variantSql,
            $sortOrder,
        );

        $result = $this->db->exec($sql);

        if ($result === false) {
            return 0;
        }

        return $this->db->getInsertId();
    }

    /**
     * Get all widget placements for a specific slot, ordered by sort_order.
     *
     * @return list<array{id: int, widget_name: string, widget_props: array<string, mixed>, widget_variant: ?string, sort_order: int}>
     */
    public function getPlacementsForSlot(string $slotName): array
    {
        $sql = sprintf(
            'SELECT id, widget_name, widget_props, widget_variant, sort_order'
            . ' FROM %s'
            . ' WHERE theme_id = %s AND slot_name = %s'
            . ' ORDER BY sort_order ASC',
            $this->table,
            $this->db->quote($this->themeId),
            $this->db->quote($slotName),
        );

        $result = $this->db->query($sql);

        if ($result === false) {
            return [];
        }

        $placements = [];
        while (($row = $this->db->fetchArray($result)) !== false) {
            $placements[] = $this->hydratePlacement($row);
        }

        $this->db->freeRecordSet($result);

        // Sort by sort_order (in-memory sort to guarantee ordering with stub DB)
        usort($placements, static fn(array $a, array $b): int => $a['sort_order'] <=> $b['sort_order']);

        return $placements;
    }

    /**
     * Get all placements for the current theme, grouped by slot name.
     *
     * @return array<string, list<array{id: int, widget_name: string, widget_props: array<string, mixed>, widget_variant: ?string, sort_order: int}>>
     */
    public function getAllPlacements(): array
    {
        $sql = sprintf(
            'SELECT id, slot_name, widget_name, widget_props, widget_variant, sort_order'
            . ' FROM %s'
            . ' WHERE theme_id = %s'
            . ' ORDER BY slot_name ASC, sort_order ASC',
            $this->table,
            $this->db->quote($this->themeId),
        );

        $result = $this->db->query($sql);

        if ($result === false) {
            return [];
        }

        /** @var array<string, list<array{id: int, widget_name: string, widget_props: array<string, mixed>, widget_variant: ?string, sort_order: int}>> $grouped */
        $grouped = [];
        while (($row = $this->db->fetchArray($result)) !== false) {
            $slotNameRaw = $row['slot_name'] ?? '';
            $slotName = is_string($slotNameRaw) ? $slotNameRaw : '';
            $grouped[$slotName][] = $this->hydratePlacement($row);
        }

        $this->db->freeRecordSet($result);

        // Sort each slot's placements by sort_order
        foreach ($grouped as &$placements) {
            usort($placements, static fn(array $a, array $b): int => $a['sort_order'] <=> $b['sort_order']);
        }

        return $grouped;
    }

    /**
     * Update widget props and variant for a specific placement.
     *
     * @param array<string, mixed> $props New widget props
     */
    public function updatePlacement(int $id, array $props, ?string $variant = null): void
    {
        $encoded = json_encode($props);
        $propsJson = is_string($encoded) ? $this->db->quote($encoded) : $this->db->quote('{}');
        $variantSql = $variant !== null ? $this->db->quote($variant) : 'NULL';

        $sql = sprintf(
            'UPDATE %s SET widget_props = %s, widget_variant = %s WHERE id = %d',
            $this->table,
            $propsJson,
            $variantSql,
            $id,
        );

        $this->db->exec($sql);
    }

    /**
     * Remove a single placement by ID.
     */
    public function removePlacement(int $id): void
    {
        $sql = sprintf(
            'DELETE FROM %s WHERE id = %d',
            $this->table,
            $id,
        );

        $this->db->exec($sql);
    }

    /**
     * Remove all placements from a specific slot for the current theme.
     */
    public function clearSlot(string $slotName): void
    {
        $sql = sprintf(
            'DELETE FROM %s WHERE theme_id = %s AND slot_name = %s',
            $this->table,
            $this->db->quote($this->themeId),
            $this->db->quote($slotName),
        );

        $this->db->exec($sql);
    }

    /**
     * Reorder placements by updating sort_order based on array index.
     *
     * @param list<int> $orderedIds Placement IDs in desired order
     */
    public function reorderPlacements(array $orderedIds): void
    {
        foreach ($orderedIds as $index => $id) {
            $sql = sprintf(
                'UPDATE %s SET sort_order = %d WHERE id = %d',
                $this->table,
                $index,
                $id,
            );

            $this->db->exec($sql);
        }
    }

    /**
     * Get a single placement by ID (any theme in the same table).
     *
     * @return array{id: int, slot_name: string, theme_id: string, widget_name: string, widget_props: array<string, mixed>, widget_variant: ?string, sort_order: int}|null
     */
    public function getPlacementById(int $id): ?array
    {
        $sql = sprintf(
            'SELECT id, theme_id, slot_name, widget_name, widget_props, widget_variant, sort_order'
            . ' FROM %s WHERE id = %d',
            $this->table,
            $id,
        );

        $result = $this->db->query($sql);
        if ($result === false) {
            return null;
        }

        $row = $this->db->fetchArray($result);
        $this->db->freeRecordSet($result);

        if ($row === false) {
            return null;
        }

        $base = $this->hydratePlacement($row);
        $slotRaw = $row['slot_name'] ?? '';
        $themeRaw = $row['theme_id'] ?? '';

        return array_merge($base, [
            'slot_name' => is_string($slotRaw) ? $slotRaw : '',
            'theme_id'  => is_string($themeRaw) ? $themeRaw : '',
        ]);
    }

    /**
     * Move a placement to a different slot (same theme).
     */
    public function movePlacement(int $id, string $newSlotName): void
    {
        $sql = sprintf(
            'UPDATE %s SET slot_name = %s, sort_order = 999 WHERE id = %d',
            $this->table,
            $this->db->quote($newSlotName),
            $id,
        );

        $this->db->exec($sql);
    }

    /**
     * Change the theme of a placement.
     */
    public function changeTheme(int $id, string $newThemeId): void
    {
        $sql = sprintf(
            'UPDATE %s SET theme_id = %s WHERE id = %d',
            $this->table,
            $this->db->quote($newThemeId),
            $id,
        );

        $this->db->exec($sql);
    }

    /**
     * Duplicate a placement to a target slot and optionally a different theme.
     *
     * @return int The new placement ID, or 0 on failure
     */
    public function duplicatePlacement(int $id, string $targetSlotName, ?string $targetThemeId = null): int
    {
        $source = $this->getPlacementById($id);
        if ($source === null) {
            return 0;
        }

        $themeId = $targetThemeId ?? $this->themeId;
        $encoded = json_encode($source['widget_props']);
        $propsJson = is_string($encoded) && $source['widget_props'] !== []
            ? $this->db->quote($encoded)
            : 'NULL';
        $variantSql = $source['widget_variant'] !== null
            ? $this->db->quote($source['widget_variant'])
            : 'NULL';

        $sql = sprintf(
            'INSERT INTO %s (theme_id, slot_name, widget_name, widget_props, widget_variant, sort_order)'
            . ' VALUES (%s, %s, %s, %s, %s, %d)',
            $this->table,
            $this->db->quote($themeId),
            $this->db->quote($targetSlotName),
            $this->db->quote($source['widget_name']),
            $propsJson,
            $variantSql,
            999,
        );

        $result = $this->db->exec($sql);
        if ($result === false) {
            return 0;
        }

        return $this->db->getInsertId();
    }

    /**
     * Create the xtf_slot_widgets table if it does not exist.
     */
    public function ensureTable(): void
    {
        $this->db->exec(Schema::slotWidgetsTableSql($this->db->prefix() . '_'));
    }

    /**
     * Hydrate a database row into a structured placement array.
     *
     * @param array<string, mixed> $row
     * @return array{id: int, widget_name: string, widget_props: array<string, mixed>, widget_variant: ?string, sort_order: int}
     */
    private function hydratePlacement(array $row): array
    {
        $propsRaw = $row['widget_props'] ?? null;
        /** @var array<string, mixed> $props */
        $props = [];

        if (is_string($propsRaw) && $propsRaw !== '') {
            $decoded = json_decode($propsRaw, true);
            if (is_array($decoded)) {
                /** @var array<string, mixed> $decoded */
                $props = $decoded;
            }
        }

        $variant = $row['widget_variant'] ?? null;

        $idRaw = $row['id'] ?? 0;
        $nameRaw = $row['widget_name'] ?? '';
        $sortRaw = $row['sort_order'] ?? 0;

        return [
            'id'             => is_numeric($idRaw) ? (int) $idRaw : 0,
            'widget_name'    => is_string($nameRaw) ? $nameRaw : '',
            'widget_props'   => $props,
            'widget_variant' => is_string($variant) && $variant !== '' ? $variant : null,
            'sort_order'     => is_numeric($sortRaw) ? (int) $sortRaw : 0,
        ];
    }
}
