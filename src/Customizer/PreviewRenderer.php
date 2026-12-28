<?php

declare(strict_types=1);

namespace Xtf\Customizer;

use Xtf\Asset\DesignTokenRegistry;
use Xtf\Enum\CardStyle;
use Xtf\Enum\LayoutMode;

/**
 * Generates CSS strings for live customizer preview.
 *
 * Combines design token CSS custom properties with preference-based
 * CSS rules (dark mode, layout, font size, card style) for real-time
 * preview injection via JavaScript.
 */
final class PreviewRenderer
{
    /**
     * Generate CSS override string combining token overrides + preference-based rules.
     *
     * @param DesignTokenRegistry  $tokens      Token registry with defaults and overrides
     * @param array<string, mixed> $preferences Current preference values
     */
    public function render(DesignTokenRegistry $tokens, array $preferences = []): string
    {
        $blocks = [];

        // 1. Token CSS custom properties in :root block
        $tokenCss = $tokens->toCssString();

        if ($tokenCss !== '') {
            $blocks[] = ':root { ' . $tokenCss . ' }';
        }

        // 2. Dark mode marker comment (JS handles the actual toggle)
        if (!empty($preferences['dark_mode'])) {
            $blocks[] = '/* [data-theme="dark"] */';
        }

        // 3. Layout preference
        $rawLayout = isset($preferences['layout']) && is_string($preferences['layout'])
            ? $preferences['layout']
            : null;
        $layout = $rawLayout !== null ? LayoutMode::tryFrom($rawLayout) : null;

        if ($layout === LayoutMode::Wide) {
            $blocks[] = 'body.layout-wide { --xtf-content-max: 1600px; }';
        } elseif ($layout === LayoutMode::Compact) {
            $blocks[] = 'body.layout-compact { --xtf-content-max: 960px; }';
        }

        // 4. Font size preference
        $fontSize = $preferences['font_size'] ?? null;

        if ($fontSize === 'small') {
            $blocks[] = ':root { font-size: 14px; }';
        } elseif ($fontSize === 'large') {
            $blocks[] = ':root { font-size: 18px; }';
        }

        // 5. Card style preference
        $rawCardStyle = isset($preferences['card_style']) && is_string($preferences['card_style'])
            ? $preferences['card_style']
            : null;
        $cardStyle = $rawCardStyle !== null ? CardStyle::tryFrom($rawCardStyle) : null;

        if ($cardStyle === CardStyle::Shadow) {
            $blocks[] = '.xtf-block, .xtf-card { box-shadow: var(--xtf-shadow-md); border: none; }';
        } elseif ($cardStyle === CardStyle::Flat) {
            $blocks[] = '.xtf-block, .xtf-card { box-shadow: none; border: none; background: var(--xtf-bg-secondary); }';
        }

        if ($blocks === []) {
            return '';
        }

        return implode("\n", $blocks);
    }

    /**
     * Wrap render() output in a <style> tag with an ID for JavaScript replacement.
     *
     * Returns empty string if render() produces empty CSS.
     *
     * @param DesignTokenRegistry  $tokens      Token registry with defaults and overrides
     * @param array<string, mixed> $preferences Current preference values
     */
    public function toStyleTag(DesignTokenRegistry $tokens, array $preferences = []): string
    {
        $css = $this->render($tokens, $preferences);

        if ($css === '') {
            return '';
        }

        return '<style id="xtf-customizer-preview">' . $css . '</style>';
    }
}
