<?php

declare(strict_types=1);

namespace Xtf\Bridge;

/**
 * Converts raw arrays to widget-compatible view models.
 *
 * Provides utility methods to transform raw module data arrays
 * into structures compatible with XMF dashboard widgets
 * (stat cards, tables, etc.).
 */
final class ModuleAdminBridge
{
    /**
     * Convert raw stat arrays to xmf:stat-card compatible data.
     *
     * Each input array must have 'title' and 'value' keys.
     * Optional 'icon' and 'tone' keys provide visual customization.
     *
     * @param array<array{title: string, value: string|int, icon?: string, tone?: string}> $stats
     *
     * @return array<array{title: string, value: string|int, icon: string, tone: string}>
     */
    public function toStatCards(array $stats): array
    {
        $result = [];

        foreach ($stats as $stat) {
            $result[] = [
                'title' => $stat['title'],
                'value' => $stat['value'],
                'icon'  => $stat['icon'] ?? '',
                'tone'  => $stat['tone'] ?? 'default',
            ];
        }

        return $result;
    }

    /**
     * Convert raw table data to xmf:table compatible data.
     *
     * @param string[]              $columns Column header labels
     * @param array<array<string>>  $rows    Table row data
     *
     * @return array{columns: string[], rows: array<array<string>>}
     */
    public function toTable(array $columns, array $rows): array
    {
        return [
            'columns' => $columns,
            'rows'    => $rows,
        ];
    }
}
