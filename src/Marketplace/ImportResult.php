<?php

declare(strict_types=1);

namespace Xtf\Marketplace;

/**
 * Typed result of a theme import operation.
 *
 * Replaces the raw associative array returned by ThemeImporter::importFromJson().
 */
final readonly class ImportResult
{
    public function __construct(
        public bool $success,
        public string $message,
        public int $placementsImported = 0,
        public int $preferencesImported = 0,
        public int $tokensImported = 0,
    ) {
    }

    /**
     * @return array{success: bool, message: string, placements_imported: int, preferences_imported: int, tokens_imported: int}
     */
    public function toArray(): array
    {
        return [
            'success'              => $this->success,
            'message'              => $this->message,
            'placements_imported'  => $this->placementsImported,
            'preferences_imported' => $this->preferencesImported,
            'tokens_imported'      => $this->tokensImported,
        ];
    }
}
