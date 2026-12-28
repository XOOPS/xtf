<?php

declare(strict_types=1);

namespace Xtf\Marketplace;

/**
 * Generates high-fidelity SVG thumbnails for widget catalog cards.
 *
 * Each stock widget has a dedicated render method producing a unique SVG.
 * Unknown widgets fall through to a generic fallback.
 *
 * Static facade preserves backward compatibility with existing call sites.
 */
final class WidgetThumbnailGenerator
{
    private const COLORS = [
        'layout'      => '#475569',
        'content'     => '#6D28D9',
        'marketing'   => '#B91C1C',
        'social'      => '#0369A1',
        'forms'       => '#1E40AF',
        'ui'          => '#4338CA',
        'ecommerce'   => '#7E22CE',
        'interaction' => '#B45309',
        'admin'       => '#1F2937',
        'general'     => '#374151',
    ];

    private static ?self $instance = null;

    /** @var array<string, string> Per-request SVG cache keyed by all rendering inputs */
    private array $cache = [];

    /** Cache hit counter — exposed for testing via getCacheHits() */
    private int $cacheHits = 0;

    /** Current title being rendered — used by svgClose() for the bottom bar */
    private string $currentTitle = '';

    /** Current category being rendered — used by svgClose() for the badge */
    private string $currentCategory = '';

    // ── Static Facade ──────────────────────────────────────────────

    public static function generate(string $widgetName, string $title, string $category): string
    {
        return self::getInstance()->doGenerate($widgetName, $title, $category);
    }

    public static function dataUri(string $widgetName, string $title, string $category): string
    {
        $svg = self::generate($widgetName, $title, $category);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public static function categoryColor(string $category): string
    {
        return self::COLORS[strtolower($category)] ?? self::COLORS['general'];
    }

    /** @internal For testing — resets the singleton and cache */
    public static function resetInstance(): void
    {
        self::$instance = null;
    }

    /** @internal For testing — returns number of cache hits since last reset */
    public static function getCacheHits(): int
    {
        return self::getInstance()->cacheHits;
    }

    private static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    // ── Instance Dispatch ──────────────────────────────────────────

    private function doGenerate(string $widgetName, string $title, string $category): string
    {
        $cacheKey = $widgetName . '|' . $title . '|' . $category;

        if (isset($this->cache[$cacheKey])) {
            $this->cacheHits++;
            return $this->cache[$cacheKey];
        }

        $shortName = str_contains($widgetName, ':')
            ? substr($widgetName, (int) strpos($widgetName, ':') + 1)
            : $widgetName;

        $method = 'render' . str_replace('_', '', ucwords($shortName, '_'));

        $safeTitle = htmlspecialchars(
            mb_strlen($title) > 35 ? mb_substr($title, 0, 35) . "\u{2026}" : $title,
            ENT_QUOTES,
            'UTF-8',
        );

        $svg = method_exists($this, $method)
            ? $this->$method($safeTitle, $category)
            : $this->renderFallback($safeTitle, $category);

        $this->cache[$cacheKey] = $svg;
        return $svg;
    }

    // ── SVG Helpers ────────────────────────────────────────────────

    /**
     * @param string $ariaLabel Pre-escaped title (already passed through htmlspecialchars in doGenerate)
     */
    /**
     * @param string $ariaLabel Pre-escaped title
     * @param string $category  Raw category name (for badge)
     */
    private function svgOpen(string $ariaLabel, string $category = ''): string
    {
        $this->currentTitle = $ariaLabel;
        $this->currentCategory = $category;

        return '<svg viewBox="0 0 440 314" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="' . $ariaLabel . ' thumbnail">'
            // Title bar at top — widget name
            . '<rect width="440" height="34" fill="#1e293b"/>'
            . '<text x="220" y="22" text-anchor="middle" fill="#f1f5f9" font-size="13" font-weight="600" font-family="system-ui,sans-serif">' . $ariaLabel . '</text>'
            . '<rect x="0" y="33" width="440" height="1" fill="#334155"/>'
            // Content area shifted down below title bar
            . '<g transform="translate(0,34)">';
    }

    private function svgClose(): string
    {
        // Bottom bar — matches original: dark overlay, category badge left, title center
        $catBadge = '';
        if ($this->currentCategory !== '') {
            $safeCat = htmlspecialchars(ucfirst($this->currentCategory), ENT_QUOTES, 'UTF-8');
            $badgeW = (int) (strlen($safeCat) * 7.5 + 16);
            $catColor = self::categoryColor($this->currentCategory);
            $catBadge = '<rect x="15" y="242" width="' . $badgeW . '" height="22" rx="11" fill="' . $catColor . '"/>'
                . '<text x="23" y="257" fill="#fff" font-size="11" font-family="system-ui,sans-serif" font-weight="600">' . $safeCat . '</text>';
        }

        return '<rect x="0" y="230" width="440" height="50" fill="#0f172a" opacity="0.6"/>'
            . '<rect x="0" y="230" width="440" height="1" fill="#f1f5f9" opacity="0.15"/>'
            . '<text x="220" y="260" text-anchor="middle" fill="#f1f5f9" font-size="13" font-weight="600" font-family="system-ui,sans-serif">' . $this->currentTitle . '</text>'
            . $catBadge
            . '</g></svg>';
    }

    // ── Fallback ───────────────────────────────────────────────────

    private function renderFallback(string $title, string $category): string
    {
        $color = self::categoryColor($category);
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            . '<rect width="440" height="6" fill="' . $color . '"/>'
            . '<g class="xtf-fallback" transform="translate(190,80)">'
            . '<rect x="0" y="12" width="60" height="48" rx="6" fill="' . $color . '" opacity="0.15"/>'
            . '<rect x="20" y="0" width="20" height="24" rx="4" fill="' . $color . '" opacity="0.25"/>'
            . '<rect x="48" y="24" width="24" height="20" rx="4" fill="' . $color . '" opacity="0.25"/>'
            . '</g>'
            . '<rect x="140" y="155" width="160" height="12" rx="2" fill="#1e293b"/>'
            . '<rect x="170" y="175" width="100" height="8" rx="2" fill="' . $color . '" opacity="0.6"/>'
            . $this->svgClose();
    }

    // ── Layout Widgets ─────────────────────────────────────────────

    private function renderHero(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<defs><linearGradient id="hG" x1="0%" y1="0%" x2="100%" y2="100%">'
            . '<stop offset="0%" stop-color="#1e3a5f"/><stop offset="100%" stop-color="#0f172a"/>'
            . '</linearGradient></defs>'
            . '<rect width="440" height="280" fill="url(#hG)"/>'
            . '<circle cx="380" cy="50" r="80" fill="#1e40af" opacity="0.08"/>'
            . '<rect x="0" y="0" width="440" height="32" fill="#0f172a" opacity="0.6"/>'
            . '<circle cx="24" cy="16" r="6" fill="#3b82f6" opacity="0.7"/>'
            . '<rect x="40" y="12" width="30" height="7" rx="2" fill="#64748b"/>'
            . '<rect x="78" y="12" width="25" height="7" rx="2" fill="#475569"/>'
            . '<rect x="370" y="9" width="50" height="14" rx="3" fill="#3b82f6" opacity="0.8"/>'
            . '<rect x="80" y="75" width="280" height="20" rx="3" fill="#e2e8f0"/>'
            . '<rect x="110" y="105" width="220" height="12" rx="2" fill="#94a3b8"/>'
            . '<rect x="130" y="123" width="180" height="10" rx="2" fill="#64748b"/>'
            . '<rect x="155" y="155" width="130" height="36" rx="6" fill="#3b82f6"/>'
            . '<rect x="180" y="168" width="80" height="10" rx="2" fill="#fff"/>'
            . '<rect x="0" y="220" width="440" height="60" fill="#0f172a" opacity="0.4"/>'
            . '<rect x="80" y="238" width="60" height="6" rx="2" fill="#475569"/>'
            . '<rect x="160" y="238" width="60" height="6" rx="2" fill="#475569"/>'
            . '<rect x="240" y="238" width="60" height="6" rx="2" fill="#475569"/>'
            . $this->svgClose();
    }

    private function renderColumns(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            . '<rect x="145" y="16" width="150" height="12" rx="2" fill="#1e293b"/>'
            // Col 1
            . '<circle cx="80" cy="70" r="16" fill="#3b82f6" opacity="0.15"/>'
            . '<rect x="68" y="64" width="24" height="12" rx="2" fill="#3b82f6" opacity="0.5"/>'
            . '<rect x="40" y="100" width="80" height="8" rx="2" fill="#1e293b"/>'
            . '<rect x="30" y="116" width="100" height="5" rx="1" fill="#94a3b8"/>'
            . '<rect x="35" y="127" width="90" height="5" rx="1" fill="#cbd5e1"/>'
            // Col 2
            . '<circle cx="220" cy="70" r="16" fill="#10b981" opacity="0.15"/>'
            . '<rect x="208" y="64" width="24" height="12" rx="2" fill="#10b981" opacity="0.5"/>'
            . '<rect x="180" y="100" width="80" height="8" rx="2" fill="#1e293b"/>'
            . '<rect x="170" y="116" width="100" height="5" rx="1" fill="#94a3b8"/>'
            . '<rect x="175" y="127" width="90" height="5" rx="1" fill="#cbd5e1"/>'
            // Col 3
            . '<circle cx="360" cy="70" r="16" fill="#f59e0b" opacity="0.15"/>'
            . '<rect x="348" y="64" width="24" height="12" rx="2" fill="#f59e0b" opacity="0.5"/>'
            . '<rect x="320" y="100" width="80" height="8" rx="2" fill="#1e293b"/>'
            . '<rect x="310" y="116" width="100" height="5" rx="1" fill="#94a3b8"/>'
            . '<rect x="315" y="127" width="90" height="5" rx="1" fill="#cbd5e1"/>'
            . $this->svgClose();
    }

    private function renderHeader(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#ffffff"/>'
            . '<rect x="0" y="110" width="440" height="56" fill="#fff" stroke="#e2e8f0" stroke-width="1"/>'
            . '<circle cx="36" cy="138" r="14" fill="#3b82f6"/>'
            . '<rect x="60" y="132" width="50" height="8" rx="2" fill="#1e293b"/>'
            . '<rect x="130" y="133" width="35" height="6" rx="2" fill="#64748b"/>'
            . '<rect x="175" y="133" width="40" height="6" rx="2" fill="#64748b"/>'
            . '<rect x="225" y="133" width="30" height="6" rx="2" fill="#64748b"/>'
            . '<rect x="345" y="128" width="70" height="22" rx="4" fill="#3b82f6"/>'
            . '<rect x="359" y="135" width="42" height="8" rx="2" fill="#fff"/>'
            . '<rect x="0" y="109" width="440" height="1" fill="#e2e8f0"/>'
            . '<rect x="0" y="166" width="440" height="1" fill="#e2e8f0"/>'
            . $this->svgClose();
    }

    private function renderFooter(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#0f172a"/>'
            // Logo area
            . '<circle cx="60" cy="50" r="12" fill="#3b82f6" opacity="0.6"/>'
            . '<rect x="80" y="44" width="60" height="8" rx="2" fill="#e2e8f0"/>'
            . '<rect x="40" y="70" width="100" height="5" rx="1" fill="#475569"/>'
            . '<rect x="40" y="80" width="80" height="5" rx="1" fill="#475569"/>'
            // Links col 1
            . '<rect x="170" y="40" width="50" height="7" rx="2" fill="#94a3b8"/>'
            . '<rect x="170" y="56" width="60" height="5" rx="1" fill="#475569"/>'
            . '<rect x="170" y="67" width="55" height="5" rx="1" fill="#475569"/>'
            . '<rect x="170" y="78" width="50" height="5" rx="1" fill="#475569"/>'
            // Links col 2
            . '<rect x="260" y="40" width="50" height="7" rx="2" fill="#94a3b8"/>'
            . '<rect x="260" y="56" width="55" height="5" rx="1" fill="#475569"/>'
            . '<rect x="260" y="67" width="60" height="5" rx="1" fill="#475569"/>'
            . '<rect x="260" y="78" width="45" height="5" rx="1" fill="#475569"/>'
            // Contact col
            . '<rect x="350" y="40" width="55" height="7" rx="2" fill="#94a3b8"/>'
            . '<rect x="350" y="56" width="70" height="5" rx="1" fill="#475569"/>'
            . '<rect x="350" y="67" width="65" height="5" rx="1" fill="#475569"/>'
            // Copyright bar
            . '<rect x="0" y="110" width="440" height="1" fill="#1e293b"/>'
            . '<rect x="150" y="122" width="140" height="5" rx="1" fill="#374151"/>'
            . $this->svgClose();
    }

    private function renderDivider(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            . '<line x1="40" y1="140" x2="195" y2="140" stroke="#d1d5db" stroke-width="1.5"/>'
            . '<line x1="245" y1="140" x2="400" y2="140" stroke="#d1d5db" stroke-width="1.5"/>'
            . '<circle cx="220" cy="140" r="8" fill="none" stroke="#94a3b8" stroke-width="1.5"/>'
            . '<rect x="216" y="136" width="8" height="8" rx="1" fill="#94a3b8" opacity="0.4"/>'
            . $this->svgClose();
    }

    // ── Marketing & Content Widgets ────────────────────────────────

    private function renderPricing(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            . '<rect x="150" y="10" width="140" height="12" rx="2" fill="#1e293b"/>'
            // Basic card
            . '<rect x="22" y="35" width="120" height="200" rx="8" fill="#fff" stroke="#e2e8f0" stroke-width="1"/>'
            . '<rect x="42" y="50" width="80" height="8" rx="2" fill="#94a3b8"/>'
            . '<text x="82" y="82" text-anchor="middle" fill="#1e293b" font-size="18" font-weight="bold" font-family="system-ui">$9</text>'
            . '<line x1="38" y1="96" x2="126" y2="96" stroke="#e2e8f0" stroke-width="0.8"/>'
            . '<circle cx="46" cy="110" r="3" fill="#22c55e"/><rect x="54" y="107" width="55" height="5" rx="1" fill="#64748b"/>'
            . '<circle cx="46" cy="124" r="3" fill="#22c55e"/><rect x="54" y="121" width="45" height="5" rx="1" fill="#64748b"/>'
            . '<circle cx="46" cy="138" r="3" fill="#d1d5db"/><rect x="54" y="135" width="50" height="5" rx="1" fill="#cbd5e1"/>'
            . '<rect x="38" y="196" width="88" height="22" rx="5" fill="#fff" stroke="#3b82f6" stroke-width="1.5"/>'
            // Pro card (highlighted)
            . '<rect x="160" y="28" width="120" height="214" rx="8" fill="#7c3aed"/>'
            . '<rect x="186" y="32" width="68" height="14" rx="7" fill="#fbbf24"/>'
            . '<rect x="180" y="56" width="80" height="8" rx="2" fill="#e2e8f0"/>'
            . '<text x="220" y="88" text-anchor="middle" fill="#fff" font-size="20" font-weight="bold" font-family="system-ui">$29</text>'
            . '<line x1="176" y1="100" x2="264" y2="100" stroke="#6d28d9" stroke-width="0.8"/>'
            . '<circle cx="184" cy="114" r="3" fill="#34d399"/><rect x="192" y="111" width="55" height="5" rx="1" fill="#e2e8f0"/>'
            . '<circle cx="184" cy="128" r="3" fill="#34d399"/><rect x="192" y="125" width="50" height="5" rx="1" fill="#e2e8f0"/>'
            . '<circle cx="184" cy="142" r="3" fill="#34d399"/><rect x="192" y="139" width="55" height="5" rx="1" fill="#e2e8f0"/>'
            . '<rect x="176" y="204" width="88" height="24" rx="6" fill="#fff"/>'
            // Enterprise card
            . '<rect x="298" y="35" width="120" height="200" rx="8" fill="#fff" stroke="#e2e8f0" stroke-width="1"/>'
            . '<rect x="318" y="50" width="80" height="8" rx="2" fill="#94a3b8"/>'
            . '<text x="358" y="82" text-anchor="middle" fill="#1e293b" font-size="18" font-weight="bold" font-family="system-ui">$99</text>'
            . '<line x1="314" y1="96" x2="402" y2="96" stroke="#e2e8f0" stroke-width="0.8"/>'
            . '<circle cx="322" cy="110" r="3" fill="#22c55e"/><rect x="330" y="107" width="55" height="5" rx="1" fill="#64748b"/>'
            . '<circle cx="322" cy="124" r="3" fill="#22c55e"/><rect x="330" y="121" width="50" height="5" rx="1" fill="#64748b"/>'
            . '<circle cx="322" cy="138" r="3" fill="#22c55e"/><rect x="330" y="135" width="55" height="5" rx="1" fill="#64748b"/>'
            . '<rect x="314" y="196" width="88" height="22" rx="5" fill="#fff" stroke="#3b82f6" stroke-width="1.5"/>'
            . $this->svgClose();
    }

    private function renderCta(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<defs><linearGradient id="cG" x1="0%" y1="0%" x2="100%" y2="100%">'
            . '<stop offset="0%" stop-color="#1e40af"/><stop offset="100%" stop-color="#3b82f6"/>'
            . '</linearGradient></defs>'
            . '<rect width="440" height="280" fill="url(#cG)"/>'
            . '<rect x="80" y="70" width="280" height="22" rx="3" fill="#fff" opacity="0.9"/>'
            . '<rect x="110" y="104" width="220" height="12" rx="2" fill="#bfdbfe"/>'
            . '<rect x="130" y="124" width="180" height="10" rx="2" fill="#93c5fd" opacity="0.6"/>'
            . '<rect x="120" y="160" width="110" height="36" rx="6" fill="#fff"/>'
            . '<rect x="245" y="160" width="110" height="36" rx="6" fill="none" stroke="#fff" stroke-width="1.5"/>'
            . $this->svgClose();
    }

    private function renderFeatures(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            . '<rect x="150" y="10" width="140" height="12" rx="2" fill="#1e293b"/>'
            // Top-left
            . '<rect x="28" y="38" width="24" height="24" rx="4" fill="#3b82f6" opacity="0.15"/>'
            . '<rect x="34" y="44" width="12" height="12" rx="2" fill="#3b82f6" opacity="0.6"/>'
            . '<rect x="60" y="42" width="90" height="8" rx="2" fill="#1e293b"/>'
            . '<rect x="60" y="56" width="130" height="5" rx="1" fill="#94a3b8"/>'
            . '<rect x="60" y="66" width="110" height="5" rx="1" fill="#cbd5e1"/>'
            // Top-right
            . '<rect x="238" y="38" width="24" height="24" rx="4" fill="#10b981" opacity="0.15"/>'
            . '<rect x="244" y="44" width="12" height="12" rx="2" fill="#10b981" opacity="0.6"/>'
            . '<rect x="270" y="42" width="90" height="8" rx="2" fill="#1e293b"/>'
            . '<rect x="270" y="56" width="130" height="5" rx="1" fill="#94a3b8"/>'
            . '<rect x="270" y="66" width="110" height="5" rx="1" fill="#cbd5e1"/>'
            // Bottom-left
            . '<rect x="28" y="98" width="24" height="24" rx="4" fill="#f59e0b" opacity="0.15"/>'
            . '<rect x="34" y="104" width="12" height="12" rx="2" fill="#f59e0b" opacity="0.6"/>'
            . '<rect x="60" y="102" width="90" height="8" rx="2" fill="#1e293b"/>'
            . '<rect x="60" y="116" width="130" height="5" rx="1" fill="#94a3b8"/>'
            . '<rect x="60" y="126" width="110" height="5" rx="1" fill="#cbd5e1"/>'
            // Bottom-right
            . '<rect x="238" y="98" width="24" height="24" rx="4" fill="#ef4444" opacity="0.15"/>'
            . '<rect x="244" y="104" width="12" height="12" rx="2" fill="#ef4444" opacity="0.6"/>'
            . '<rect x="270" y="102" width="90" height="8" rx="2" fill="#1e293b"/>'
            . '<rect x="270" y="116" width="130" height="5" rx="1" fill="#94a3b8"/>'
            . '<rect x="270" y="126" width="110" height="5" rx="1" fill="#cbd5e1"/>'
            . $this->svgClose();
    }

    private function renderPosts(string $title, string $category): string
    {
        $card = fn(int $x): string =>
            '<rect x="' . $x . '" y="38" width="120" height="70" rx="4" fill="#e2e8f0"/>'
            . '<rect x="' . ($x + 8) . '" y="116" width="104" height="7" rx="2" fill="#1e293b"/>'
            . '<rect x="' . ($x + 8) . '" y="128" width="60" height="5" rx="1" fill="#94a3b8"/>'
            . '<rect x="' . ($x + 8) . '" y="140" width="100" height="4" rx="1" fill="#cbd5e1"/>'
            . '<rect x="' . ($x + 8) . '" y="148" width="90" height="4" rx="1" fill="#cbd5e1"/>';

        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            . '<rect x="130" y="10" width="180" height="12" rx="2" fill="#1e293b"/>'
            . $card(20) . $card(160) . $card(300)
            . $this->svgClose();
    }

    private function renderContent(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#fff"/>'
            . '<rect x="40" y="25" width="240" height="16" rx="2" fill="#1e293b"/>'
            . '<rect x="40" y="48" width="180" height="8" rx="2" fill="#94a3b8"/>'
            . '<rect x="40" y="72" width="260" height="5" rx="1" fill="#64748b"/>'
            . '<rect x="40" y="83" width="250" height="5" rx="1" fill="#94a3b8"/>'
            . '<rect x="40" y="94" width="240" height="5" rx="1" fill="#94a3b8"/>'
            // Pull quote
            . '<rect x="60" y="112" width="3" height="40" fill="#3b82f6" rx="1"/>'
            . '<rect x="75" y="118" width="180" height="6" rx="1" fill="#475569"/>'
            . '<rect x="75" y="130" width="160" height="6" rx="1" fill="#64748b"/>'
            . '<rect x="75" y="142" width="140" height="6" rx="1" fill="#94a3b8"/>'
            // Image placeholder
            . '<rect x="300" y="70" width="110" height="85" rx="4" fill="#e2e8f0"/>'
            . $this->svgClose();
    }

    private function renderCounter(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            . '<text x="70" y="105" text-anchor="middle" fill="#1e293b" font-size="26" font-weight="bold" font-family="system-ui">1,247</text>'
            . '<rect x="40" y="115" width="60" height="6" rx="2" fill="#94a3b8"/>'
            . '<line x1="120" y1="60" x2="120" y2="135" stroke="#e2e8f0" stroke-width="1"/>'
            . '<text x="180" y="105" text-anchor="middle" fill="#1e293b" font-size="26" font-weight="bold" font-family="system-ui">856</text>'
            . '<rect x="152" y="115" width="56" height="6" rx="2" fill="#94a3b8"/>'
            . '<line x1="230" y1="60" x2="230" y2="135" stroke="#e2e8f0" stroke-width="1"/>'
            . '<text x="290" y="105" text-anchor="middle" fill="#1e293b" font-size="26" font-weight="bold" font-family="system-ui">99%</text>'
            . '<rect x="262" y="115" width="56" height="6" rx="2" fill="#94a3b8"/>'
            . '<line x1="340" y1="60" x2="340" y2="135" stroke="#e2e8f0" stroke-width="1"/>'
            . '<text x="390" y="105" text-anchor="middle" fill="#1e293b" font-size="26" font-weight="bold" font-family="system-ui">24/7</text>'
            . '<rect x="366" y="115" width="48" height="6" rx="2" fill="#94a3b8"/>'
            . $this->svgClose();
    }

    // ── Social & Form Widgets ──────────────────────────────────────

    private function renderTestimonial(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f0f9ff"/>'
            . '<rect x="50" y="20" width="340" height="220" rx="12" fill="#fff" stroke="#e2e8f0" stroke-width="1"/>'
            . '<text x="80" y="58" fill="#0ea5e9" font-size="36" font-family="Georgia" opacity="0.25">"</text>'
            . '<rect x="80" y="68" width="260" height="8" rx="2" fill="#475569"/>'
            . '<rect x="80" y="82" width="230" height="8" rx="2" fill="#64748b"/>'
            . '<rect x="80" y="96" width="200" height="8" rx="2" fill="#94a3b8"/>'
            // Stars
            . '<polygon points="86,120 88,126 94,126 89,130 91,136 86,132 81,136 83,130 78,126 84,126" fill="#fbbf24"/>'
            . '<polygon points="102,120 104,126 110,126 105,130 107,136 102,132 97,136 99,130 94,126 100,126" fill="#fbbf24"/>'
            . '<polygon points="118,120 120,126 126,126 121,130 123,136 118,132 113,136 115,130 110,126 116,126" fill="#fbbf24"/>'
            . '<polygon points="134,120 136,126 142,126 137,130 139,136 134,132 129,136 131,130 126,126 132,126" fill="#fbbf24"/>'
            . '<polygon points="150,120 152,126 158,126 153,130 155,136 150,132 145,136 147,130 142,126 148,126" fill="#fbbf24"/>'
            . '<line x1="80" y1="150" x2="360" y2="150" stroke="#f1f5f9" stroke-width="1"/>'
            // Avatar
            . '<circle cx="105" cy="178" r="20" fill="#e0f2fe"/>'
            . '<circle cx="105" cy="172" r="7" fill="#0ea5e9" opacity="0.4"/>'
            . '<ellipse cx="105" cy="190" rx="12" ry="7" fill="#0ea5e9" opacity="0.2"/>'
            . '<rect x="135" y="170" width="80" height="8" rx="2" fill="#1e293b"/>'
            . '<rect x="135" y="184" width="100" height="6" rx="2" fill="#94a3b8"/>'
            . $this->svgClose();
    }

    private function renderTeam(string $title, string $category): string
    {
        $person = fn(int $cx): string =>
            '<circle cx="' . $cx . '" cy="70" r="22" fill="#e2e8f0"/>'
            . '<circle cx="' . $cx . '" cy="64" r="8" fill="#94a3b8"/>'
            . '<ellipse cx="' . $cx . '" cy="82" rx="12" ry="7" fill="#94a3b8" opacity="0.4"/>'
            . '<rect x="' . ($cx - 30) . '" y="100" width="60" height="7" rx="2" fill="#1e293b"/>'
            . '<rect x="' . ($cx - 25) . '" y="112" width="50" height="5" rx="1" fill="#94a3b8"/>';

        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            . '<rect x="130" y="10" width="180" height="12" rx="2" fill="#1e293b"/>'
            . $person(80) . $person(180) . $person(280) . $person(380)
            . $this->svgClose();
    }

    private function renderPartners(string $title, string $category): string
    {
        $logo = fn(int $x): string =>
            '<rect x="' . $x . '" y="105" width="60" height="40" rx="4" fill="#f1f5f9" stroke="#e2e8f0" stroke-width="1"/>'
            . '<rect x="' . ($x + 15) . '" y="118" width="30" height="12" rx="2" fill="#d1d5db"/>';

        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#fff"/>'
            . '<rect x="150" y="70" width="140" height="10" rx="2" fill="#94a3b8"/>'
            . $logo(20) . $logo(95) . $logo(170) . $logo(245) . $logo(320)
            . $this->svgClose();
    }

    private function renderSocial(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            . '<rect x="140" y="60" width="160" height="12" rx="2" fill="#1e293b"/>'
            . '<rect x="155" y="78" width="130" height="8" rx="2" fill="#94a3b8"/>'
            . '<circle cx="130" cy="130" r="18" fill="#1877f2"/>'  // Facebook
            . '<circle cx="180" cy="130" r="18" fill="#1da1f2"/>'  // Twitter
            . '<circle cx="230" cy="130" r="18" fill="#e4405f"/>'  // Instagram
            . '<circle cx="280" cy="130" r="18" fill="#0a66c2"/>'  // LinkedIn
            . '<circle cx="330" cy="130" r="18" fill="#ff0000"/>'  // YouTube
            // Subtle inner icons (small rects)
            . '<rect x="125" y="125" width="10" height="10" rx="1" fill="#fff" opacity="0.6"/>'
            . '<rect x="175" y="125" width="10" height="10" rx="1" fill="#fff" opacity="0.6"/>'
            . '<rect x="225" y="125" width="10" height="10" rx="1" fill="#fff" opacity="0.6"/>'
            . '<rect x="275" y="125" width="10" height="10" rx="1" fill="#fff" opacity="0.6"/>'
            . '<rect x="325" y="125" width="10" height="10" rx="1" fill="#fff" opacity="0.6"/>'
            . $this->svgClose();
    }

    private function renderContact(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f1f5f9"/>'
            . '<rect x="70" y="10" width="300" height="255" rx="10" fill="#fff" stroke="#e2e8f0" stroke-width="1"/>'
            . '<rect x="155" y="24" width="130" height="12" rx="2" fill="#1e293b"/>'
            . '<rect x="175" y="42" width="90" height="7" rx="2" fill="#94a3b8"/>'
            // Name field
            . '<rect x="100" y="64" width="45" height="6" rx="1" fill="#475569"/>'
            . '<rect x="100" y="75" width="240" height="28" rx="5" fill="#f8fafc" stroke="#d1d5db" stroke-width="1"/>'
            . '<rect x="112" y="85" width="70" height="7" rx="2" fill="#d1d5db"/>'
            // Email field
            . '<rect x="100" y="113" width="35" height="6" rx="1" fill="#475569"/>'
            . '<rect x="100" y="124" width="240" height="28" rx="5" fill="#f8fafc" stroke="#d1d5db" stroke-width="1"/>'
            . '<rect x="112" y="134" width="90" height="7" rx="2" fill="#d1d5db"/>'
            // Message field
            . '<rect x="100" y="162" width="55" height="6" rx="1" fill="#475569"/>'
            . '<rect x="100" y="173" width="240" height="44" rx="5" fill="#f8fafc" stroke="#d1d5db" stroke-width="1"/>'
            . '<rect x="112" y="184" width="150" height="6" rx="2" fill="#d1d5db"/>'
            . '<rect x="112" y="196" width="110" height="6" rx="2" fill="#e2e8f0"/>'
            // Submit
            . '<rect x="230" y="225" width="110" height="30" rx="6" fill="#3b82f6"/>'
            . '<rect x="256" y="236" width="58" height="8" rx="2" fill="#fff"/>'
            . $this->svgClose();
    }

    // ── UI Widgets ─────────────────────────────────────────────────

    private function renderAlert(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            . '<rect x="40" y="80" width="360" height="100" rx="8" fill="#eff6ff" stroke="#bfdbfe" stroke-width="1"/>'
            . '<rect x="40" y="80" width="4" height="100" rx="2" fill="#3b82f6"/>'
            . '<circle cx="72" cy="110" r="14" fill="#3b82f6" opacity="0.15"/>'
            . '<rect x="66" y="104" width="12" height="12" rx="2" fill="#3b82f6" opacity="0.5"/>'
            . '<rect x="96" y="104" width="120" height="9" rx="2" fill="#1e293b"/>'
            . '<rect x="96" y="124" width="280" height="6" rx="1" fill="#64748b"/>'
            . '<rect x="96" y="136" width="250" height="6" rx="1" fill="#94a3b8"/>'
            . '<rect x="96" y="148" width="200" height="6" rx="1" fill="#cbd5e1"/>'
            . $this->svgClose();
    }

    private function renderAccordion(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            // Item 1 (expanded)
            . '<rect x="40" y="30" width="360" height="100" rx="6" fill="#fff" stroke="#e2e8f0" stroke-width="1"/>'
            . '<rect x="60" y="48" width="180" height="8" rx="2" fill="#1e293b"/>'
            . '<text x="378" y="55" fill="#3b82f6" font-size="14" font-family="system-ui">&#x25BC;</text>'
            . '<rect x="60" y="70" width="300" height="5" rx="1" fill="#64748b"/>'
            . '<rect x="60" y="81" width="280" height="5" rx="1" fill="#94a3b8"/>'
            . '<rect x="60" y="92" width="260" height="5" rx="1" fill="#94a3b8"/>'
            . '<rect x="60" y="103" width="240" height="5" rx="1" fill="#cbd5e1"/>'
            // Item 2 (collapsed)
            . '<rect x="40" y="135" width="360" height="40" rx="6" fill="#fff" stroke="#e2e8f0" stroke-width="1"/>'
            . '<rect x="60" y="150" width="180" height="8" rx="2" fill="#1e293b"/>'
            . '<text x="378" y="158" fill="#94a3b8" font-size="14" font-family="system-ui">&#x25B6;</text>'
            // Item 3 (collapsed)
            . '<rect x="40" y="180" width="360" height="40" rx="6" fill="#fff" stroke="#e2e8f0" stroke-width="1"/>'
            . '<rect x="60" y="195" width="160" height="8" rx="2" fill="#1e293b"/>'
            . '<text x="378" y="203" fill="#94a3b8" font-size="14" font-family="system-ui">&#x25B6;</text>'
            . $this->svgClose();
    }

    private function renderTabs(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            // Tab bar
            . '<rect x="40" y="50" width="360" height="36" rx="0" fill="#fff"/>'
            . '<rect x="40" y="50" width="90" height="36" fill="#fff"/>'
            . '<rect x="40" y="84" width="90" height="2" fill="#3b82f6"/>'
            . '<rect x="55" y="63" width="60" height="7" rx="2" fill="#3b82f6"/>'
            . '<rect x="145" y="63" width="60" height="7" rx="2" fill="#94a3b8"/>'
            . '<rect x="220" y="63" width="60" height="7" rx="2" fill="#94a3b8"/>'
            . '<rect x="295" y="63" width="60" height="7" rx="2" fill="#94a3b8"/>'
            . '<rect x="40" y="84" width="360" height="1" fill="#e2e8f0"/>'
            // Content panel
            . '<rect x="60" y="104" width="200" height="8" rx="2" fill="#1e293b"/>'
            . '<rect x="60" y="122" width="300" height="5" rx="1" fill="#64748b"/>'
            . '<rect x="60" y="133" width="280" height="5" rx="1" fill="#94a3b8"/>'
            . '<rect x="60" y="144" width="260" height="5" rx="1" fill="#cbd5e1"/>'
            . $this->svgClose();
    }

    private function renderTable(string $title, string $category): string
    {
        $row = fn(int $y, string $bg): string =>
            '<rect x="40" y="' . $y . '" width="360" height="28" fill="' . $bg . '"/>'
            . '<rect x="55" y="' . ($y + 9) . '" width="50" height="6" rx="1" fill="#64748b"/>'
            . '<rect x="130" y="' . ($y + 9) . '" width="80" height="6" rx="1" fill="#64748b"/>'
            . '<rect x="240" y="' . ($y + 9) . '" width="40" height="6" rx="1" fill="#64748b"/>'
            . '<rect x="320" y="' . ($y + 9) . '" width="60" height="6" rx="1" fill="#64748b"/>';

        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#fff"/>'
            // Header row
            . '<rect x="40" y="40" width="360" height="30" rx="4 4 0 0" fill="#3b82f6"/>'
            . '<rect x="55" y="50" width="50" height="7" rx="1" fill="#fff"/>'
            . '<rect x="130" y="50" width="70" height="7" rx="1" fill="#fff"/>'
            . '<rect x="240" y="50" width="40" height="7" rx="1" fill="#fff"/>'
            . '<rect x="320" y="50" width="55" height="7" rx="1" fill="#fff"/>'
            . $row(70, '#f8fafc') . $row(98, '#fff') . $row(126, '#f8fafc') . $row(154, '#fff')
            . '<rect x="40" y="70" width="360" height="0.5" fill="#e2e8f0"/>'
            . '<rect x="40" y="98" width="360" height="0.5" fill="#e2e8f0"/>'
            . '<rect x="40" y="126" width="360" height="0.5" fill="#e2e8f0"/>'
            . '<rect x="40" y="154" width="360" height="0.5" fill="#e2e8f0"/>'
            . $this->svgClose();
    }

    private function renderStatCard(string $title, string $category): string
    {
        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            . '<rect x="60" y="40" width="320" height="180" rx="10" fill="#fff" stroke="#e2e8f0" stroke-width="1"/>'
            . '<rect x="90" y="62" width="80" height="7" rx="2" fill="#94a3b8"/>'
            . '<text x="90" y="110" fill="#1e293b" font-size="36" font-weight="bold" font-family="system-ui">2,847</text>'
            // Trend arrow (up, green)
            . '<polygon points="280,100 290,85 300,100" fill="#22c55e"/>'
            . '<rect x="286" y="100" width="8" height="12" fill="#22c55e"/>'
            . '<rect x="310" y="94" width="40" height="7" rx="2" fill="#22c55e"/>'
            // Sparkline
            . '<polyline points="90,170 120,165 150,172 180,155 210,160 240,145 270,150 300,135 330,140 350,130" fill="none" stroke="#3b82f6" stroke-width="2" stroke-linecap="round"/>'
            . $this->svgClose();
    }

    private function renderRating(string $title, string $category): string
    {
        $star = fn(int $x): string =>
            '<polygon points="' . ($x + 6) . ',24 ' . ($x + 8) . ',30 ' . ($x + 14) . ',30 ' . ($x + 9) . ',34 ' . ($x + 11) . ',40 ' . ($x + 6) . ',36 ' . ($x + 1) . ',40 ' . ($x + 3) . ',34 ' . ($x - 2) . ',30 ' . ($x + 4) . ',30" fill="#fbbf24"/>';
        $bar = fn(int $y, int $w, string $label): string =>
            '<rect x="160" y="' . $y . '" width="' . $w . '" height="10" rx="2" fill="#fbbf24" opacity="0.7"/>'
            . '<rect x="160" y="' . $y . '" width="200" height="10" rx="2" fill="#f1f5f9"/>'
            . '<rect x="160" y="' . $y . '" width="' . $w . '" height="10" rx="2" fill="#fbbf24" opacity="0.7"/>'
            . '<text x="145" y="' . ($y + 9) . '" text-anchor="end" fill="#64748b" font-size="10" font-family="system-ui">' . $label . '</text>';

        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#fff"/>'
            . '<text x="90" y="85" text-anchor="middle" fill="#1e293b" font-size="36" font-weight="bold" font-family="system-ui">4.8</text>'
            . '<g transform="translate(48,90)">' . $star(0) . $star(16) . $star(32) . $star(48) . $star(64) . '</g>'
            . '<rect x="56" y="140" width="70" height="6" rx="2" fill="#94a3b8"/>'
            . $bar(60, 190, '5') . $bar(78, 140, '4') . $bar(96, 60, '3') . $bar(114, 30, '2') . $bar(132, 15, '1')
            . $this->svgClose();
    }

    private function renderShop(string $title, string $category): string
    {
        $product = fn(int $x): string =>
            '<rect x="' . $x . '" y="30" width="160" height="200" rx="8" fill="#fff" stroke="#e2e8f0" stroke-width="1"/>'
            . '<rect x="' . $x . '" y="30" width="160" height="90" rx="8 8 0 0" fill="#f1f5f9"/>'
            . '<rect x="' . ($x + 50) . '" y="55" width="60" height="40" rx="4" fill="#d1d5db"/>'
            . '<rect x="' . ($x + 16) . '" y="132" width="128" height="8" rx="2" fill="#1e293b"/>'
            . '<text x="' . ($x + 16) . '" y="160" fill="#1e293b" font-size="16" font-weight="bold" font-family="system-ui">$29.99</text>'
            // Mini stars
            . '<rect x="' . ($x + 16) . '" y="170" width="50" height="6" rx="1" fill="#fbbf24" opacity="0.5"/>'
            // Button
            . '<rect x="' . ($x + 16) . '" y="190" width="128" height="28" rx="6" fill="#3b82f6"/>'
            . '<rect x="' . ($x + 40) . '" y="200" width="80" height="8" rx="2" fill="#fff"/>';

        return $this->svgOpen($title, $category)
            . '<rect width="440" height="280" fill="#f8fafc"/>'
            . $product(30) . $product(250)
            . $this->svgClose();
    }
}
