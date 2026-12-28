<?php

declare(strict_types=1);

namespace Xtf\Customizer\Admin;

use Xtf\Customizer\CustomizerService;
use Xtf\Logging\ErrorLogger;

/**
 * Handles save, reset, and preview AJAX requests from the admin customizer panel.
 *
 * Each method returns an associative array suitable for JSON encoding as an AJAX response.
 * Non-admin users are restricted: they can only save user-overridable preferences and
 * generate preview CSS. Token management and reset operations require admin access.
 */
final class CustomizerController
{
    public function __construct(
        private readonly CustomizerService $service,
        private readonly bool $isAdmin = false,
    ) {
    }

    /**
     * Save multiple preferences at once.
     *
     * Non-admins can only save keys that are marked as user_overridable in the manifest.
     * Admin users can save all keys.
     *
     * @param array<string, mixed> $data key => value pairs
     * @return array{success: bool, message: string}
     */
    public function savePreferences(array $data): array
    {
        try {
            $manager = $this->service->preferencesManager();

            foreach ($data as $key => $value) {
                if (!$this->isAdmin && !$manager->isUserOverridable($key)) {
                    continue;
                }

                $this->service->savePreference($key, $value);
            }

            return ['success' => true, 'message' => 'Preferences saved.'];
        } catch (\RuntimeException | \PDOException $e) {
            ErrorLogger::log($e, 'CustomizerController::savePreferences');
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Save multiple token overrides at once.
     *
     * Only admins can save design token overrides.
     *
     * @param array<string, string> $tokens key => value pairs
     * @return array{success: bool, message: string}
     */
    public function saveTokens(array $tokens): array
    {
        if (!$this->isAdmin) {
            return ['success' => false, 'message' => 'Admin access required.'];
        }

        try {
            foreach ($tokens as $key => $value) {
                $this->service->saveToken($key, $value);
            }

            return ['success' => true, 'message' => 'Tokens saved.'];
        } catch (\RuntimeException | \PDOException $e) {
            ErrorLogger::log($e, 'CustomizerController::saveTokens');
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Reset all preferences to defaults.
     *
     * Only admins can reset preferences.
     *
     * @return array{success: bool, message: string}
     */
    public function resetPreferences(): array
    {
        if (!$this->isAdmin) {
            return ['success' => false, 'message' => 'Admin access required.'];
        }

        try {
            $this->service->resetPreferences();

            return ['success' => true, 'message' => 'Preferences reset to defaults.'];
        } catch (\RuntimeException | \PDOException $e) {
            ErrorLogger::log($e, 'CustomizerController::resetPreferences');
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Reset all token overrides.
     *
     * Only admins can reset tokens.
     *
     * @return array{success: bool, message: string}
     */
    public function resetTokens(): array
    {
        if (!$this->isAdmin) {
            return ['success' => false, 'message' => 'Admin access required.'];
        }

        try {
            $this->service->resetTokens();

            return ['success' => true, 'message' => 'Tokens reset to defaults.'];
        } catch (\RuntimeException | \PDOException $e) {
            ErrorLogger::log($e, 'CustomizerController::resetTokens');
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Generate preview CSS with temporary overrides.
     *
     * Available to both admins and non-admins for live preview.
     *
     * @param array<string, string> $tokenOverrides Temporary token overrides for preview
     * @param array<string, mixed>  $prefOverrides  Temporary preference overrides for preview
     * @return array{success: bool, css: string}
     */
    public function previewCss(array $tokenOverrides = [], array $prefOverrides = []): array
    {
        try {
            $css = $this->service->previewCss($tokenOverrides, $prefOverrides);

            return ['success' => true, 'css' => $css];
        } catch (\RuntimeException | \PDOException $e) {
            ErrorLogger::log($e, 'CustomizerController::previewCss');
            return ['success' => false, 'css' => ''];
        }
    }
}
