<?php

declare(strict_types=1);

namespace Xtf\Marketplace\Admin;

use Xtf\Marketplace\PropConfigEditor;
use Xtf\Marketplace\SlotPlacementManager;
use Xtf\Marketplace\ThemeExporter;
use Xtf\Marketplace\ThemeImporter;
use Xtf\Marketplace\WidgetCatalog;

/**
 * Admin endpoints for placing, configuring, and ordering widgets in slots.
 *
 * Provides CRUD operations for slot placements, prop configuration forms,
 * and theme export/import. Mutating operations require admin privileges;
 * read-only operations are available to all users.
 *
 * All methods return associative arrays suitable for JSON encoding as AJAX responses.
 */
final class PlacementController
{
    public function __construct(
        private readonly SlotPlacementManager $placements,
        private readonly WidgetCatalog $catalog,
        private readonly PropConfigEditor $propEditor,
        private readonly ?ThemeExporter $exporter = null,
        private readonly ?ThemeImporter $importer = null,
        private readonly bool $isAdmin = false,
    ) {
    }

    /**
     * Place a widget into a slot.
     *
     * @param array<string, mixed> $props Widget configuration props
     *
     * @return array{success: bool, placement_id?: int, message?: string}
     */
    public function placeWidget(
        string $slotName,
        string $widgetName,
        array $props = [],
        ?string $variant = null,
    ): array {
        if (!$this->isAdmin) {
            return self::denied();
        }

        $id = $this->placements->placeWidget($slotName, $widgetName, $props, $variant);

        if ($id === 0) {
            return [
                'success' => false,
                'message' => 'Failed to place widget.',
            ];
        }

        return [
            'success'      => true,
            'placement_id' => $id,
        ];
    }

    /**
     * Get all widget placements for a specific slot, ordered by sort_order.
     *
     * @return array{success: bool, placements: list<array{id: int, widget_name: string, widget_props: array<string, mixed>, widget_variant: ?string, sort_order: int}>}
     */
    public function getSlotPlacements(string $slotName): array
    {
        return [
            'success'    => true,
            'placements' => $this->placements->getPlacementsForSlot($slotName),
        ];
    }

    /**
     * Get all placements for the current theme, grouped by slot name.
     *
     * @return array{success: bool, slots: array<string, list<array{id: int, widget_name: string, widget_props: array<string, mixed>, widget_variant: ?string, sort_order: int}>>}
     */
    public function getAllPlacements(): array
    {
        return [
            'success' => true,
            'slots'   => $this->placements->getAllPlacements(),
        ];
    }

    /**
     * Update widget props and variant for a specific placement.
     *
     * @param array<string, mixed> $props New widget props
     *
     * @return array{success: bool, message?: string}
     */
    public function updateProps(int $placementId, array $props, ?string $variant = null): array
    {
        if (!$this->isAdmin) {
            return self::denied();
        }

        $this->placements->updatePlacement($placementId, $props, $variant);

        return ['success' => true];
    }

    /**
     * Remove a single placement by ID.
     *
     * @return array{success: bool, message?: string}
     */
    public function removeWidget(int $placementId): array
    {
        if (!$this->isAdmin) {
            return self::denied();
        }

        $this->placements->removePlacement($placementId);

        return ['success' => true];
    }

    /**
     * Remove all placements from a specific slot.
     *
     * @return array{success: bool, message?: string}
     */
    public function clearSlot(string $slotName): array
    {
        if (!$this->isAdmin) {
            return self::denied();
        }

        $this->placements->clearSlot($slotName);

        return ['success' => true];
    }

    /**
     * Reorder placements within a slot.
     *
     * @param list<int> $orderedIds Placement IDs in desired order
     *
     * @return array{success: bool, message?: string}
     */
    public function reorder(string $slotName, array $orderedIds): array
    {
        if (!$this->isAdmin) {
            return self::denied();
        }

        $this->placements->reorderPlacements($orderedIds);

        return ['success' => true];
    }

    /**
     * Get prop configuration form fields for a widget.
     *
     * Delegates to PropConfigEditor to generate HTML form fields
     * based on the widget's PropSchema.
     *
     * @param array<string, mixed> $currentValues Override defaults
     *
     * @return array{success: bool, fields?: array<string, string>, message?: string}
     */
    public function getPropForm(string $widgetName, array $currentValues = []): array
    {
        $definition = $this->catalog->all()[$widgetName] ?? null;

        if ($definition === null) {
            return [
                'success' => false,
                'message' => "Widget '{$widgetName}' not found.",
            ];
        }

        $fields = $this->propEditor->fieldsForWidget($definition, $currentValues);

        return [
            'success' => true,
            'fields'  => $fields,
        ];
    }

    /**
     * Move a placement to a different slot (same theme).
     *
     * @return array{success: bool, message?: string}
     */
    public function moveToSlot(int $placementId, string $newSlotName): array
    {
        if (!$this->isAdmin) {
            return self::denied();
        }

        if ($newSlotName === '') {
            return ['success' => false, 'message' => 'Slot name is required.'];
        }

        $this->placements->movePlacement($placementId, $newSlotName);

        return ['success' => true];
    }

    /**
     * Change the theme of a placement.
     *
     * @return array{success: bool, message?: string}
     */
    public function changeTheme(int $placementId, string $newThemeId): array
    {
        if (!$this->isAdmin) {
            return self::denied();
        }

        if ($newThemeId === '') {
            return ['success' => false, 'message' => 'Theme ID is required.'];
        }

        $this->placements->changeTheme($placementId, $newThemeId);

        return ['success' => true];
    }

    /**
     * Duplicate a placement to a target slot and optionally a different theme.
     *
     * @return array{success: bool, placement_id?: int, message?: string}
     */
    public function duplicateWidget(int $placementId, string $targetSlotName, ?string $targetThemeId = null): array
    {
        if (!$this->isAdmin) {
            return self::denied();
        }

        if ($targetSlotName === '') {
            return ['success' => false, 'message' => 'Target slot name is required.'];
        }

        $newId = $this->placements->duplicatePlacement($placementId, $targetSlotName, $targetThemeId);

        if ($newId === 0) {
            return ['success' => false, 'message' => 'Failed to duplicate widget.'];
        }

        return ['success' => true, 'placement_id' => $newId];
    }

    /**
     * Export the current theme configuration as JSON.
     *
     * Delegates to ThemeExporter.
     *
     * @return array{success: bool, json?: string, message?: string}
     */
    public function exportTheme(): array
    {
        if (!$this->isAdmin) {
            return self::denied();
        }

        if ($this->exporter === null) {
            return [
                'success' => false,
                'message' => 'Export is not available.',
            ];
        }

        return [
            'success' => true,
            'json'    => $this->exporter->toJson(),
        ];
    }

    /**
     * Import theme configuration from a JSON string.
     *
     * Delegates to ThemeImporter.
     *
     * @return array{success: bool, message: string, import_result?: array{success: bool, message: string, placements_imported: int, preferences_imported: int, tokens_imported: int}}
     */
    public function importTheme(string $json, bool $replace = false): array
    {
        if (!$this->isAdmin) {
            return self::denied();
        }

        if ($this->importer === null) {
            return [
                'success' => false,
                'message' => 'Import is not available.',
            ];
        }

        $importResult = $this->importer->importFromJson($json, $replace);

        return [
            'success'       => $importResult['success'],
            'message'       => $importResult['message'],
            'import_result' => $importResult,
        ];
    }

    /**
     * Standard "access denied" response for non-admin users.
     *
     * @return array{success: bool, message: string}
     */
    private static function denied(): array
    {
        return [
            'success' => false,
            'message' => 'Access denied. Admin privileges required.',
        ];
    }
}
