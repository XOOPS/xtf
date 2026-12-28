<?php

declare(strict_types=1);

namespace Xtf\Customizer\Admin;

use Xtf\Enum\PreferenceType;
use Xtf\Preferences\PreferencesManager;
use Xtf\Theme\PreferenceDefinition;
use Xtf\Theme\ThemeManifest;

/**
 * Auto-generates HTML form fields from theme.json preferences and tokens sections.
 *
 * Reads the full preference schema from theme.json:
 * - "type" field ("boolean", "select", "text"/"string") determines the input type;
 *   if absent, type is inferred from the default value (bool → checkbox, else text)
 * - "label" field provides the human-readable label; if absent, derived from the key
 * - "choices" field (list of strings) provides options for select dropdowns
 *
 * Token fields use color pickers for "color.*" keys and text inputs for the rest.
 * All output values are HTML-escaped via htmlspecialchars().
 */
final class CustomizerForm
{
    public function __construct(
        private readonly ThemeManifest $manifest,
        private readonly PreferencesManager $preferences,
    ) {
    }

    /**
     * Generate preference form fields as HTML strings.
     *
     * @return array<string, string> preference_key => HTML field string
     */
    public function preferenceFields(bool $isAdmin = true): array
    {
        $definitions = $this->manifest->preferenceDefinitions();
        $fields = [];

        foreach ($definitions as $key => $definition) {
            if (!$isAdmin && !$definition->userOverridable) {
                continue;
            }

            $currentValue = $this->preferences->get($key);
            $escapedLabel = $this->escape($definition->label);
            $stringValue = $this->mixedToString($currentValue);

            $fields[$key] = match ($definition->type) {
                PreferenceType::Bool => $this->renderCheckbox($key, $escapedLabel, (bool) $currentValue),
                PreferenceType::Select => $this->renderSelect(
                    $key,
                    $escapedLabel,
                    $definition->choices,
                    $this->escape($stringValue),
                ),
                default => $this->renderTextInput(
                    'pref',
                    $key,
                    $escapedLabel,
                    $this->escape($stringValue),
                ),
            };
        }

        return $fields;
    }

    /**
     * Generate design token form fields as HTML strings.
     *
     * @return array<string, string> token_key => HTML field string
     */
    public function tokenFields(): array
    {
        $tokens = $this->manifest->tokens();
        $fields = [];

        foreach ($tokens as $key => $defaultValue) {
            $label = ucwords(str_replace('.', ' ', $key));
            $escapedLabel = $this->escape($label);
            $escapedValue = $this->escape($defaultValue);

            if (str_starts_with($key, 'color.')) {
                $escapedKey = $this->escape($key);
                $fields[$key] = sprintf(
                    '<label>%s <input type="color" name="token[%s]" value="%s"></label>',
                    $escapedLabel,
                    $escapedKey,
                    $escapedValue,
                );
            } else {
                $fields[$key] = $this->renderTextInput('token', $key, $escapedLabel, $escapedValue);
            }
        }

        return $fields;
    }

    /**
     * Render a checkbox field for boolean preferences.
     */
    private function renderCheckbox(string $key, string $label, bool $checked): string
    {
        $escapedKey = $this->escape($key);
        $checkedAttr = $checked ? ' checked' : '';

        return sprintf(
            '<label><input type="checkbox" name="pref[%s]"%s> %s</label>',
            $escapedKey,
            $checkedAttr,
            $label,
        );
    }

    /**
     * Render a select field for preferences with predefined choices.
     *
     * @param list<string> $choices
     */
    private function renderSelect(string $key, string $label, array $choices, string $currentValue): string
    {
        $escapedKey = $this->escape($key);
        $optionHtml = '';

        foreach ($choices as $choice) {
            $escapedChoice = $this->escape($choice);
            $selectedAttr = ($escapedChoice === $currentValue) ? ' selected' : '';
            $optionHtml .= sprintf(
                '<option value="%s"%s>%s</option>',
                $escapedChoice,
                $selectedAttr,
                $escapedChoice,
            );
        }

        return sprintf(
            '<label>%s <select name="pref[%s]">%s</select></label>',
            $label,
            $escapedKey,
            $optionHtml,
        );
    }

    /**
     * Render a text input field.
     */
    private function renderTextInput(string $namespace, string $key, string $label, string $value): string
    {
        $escapedKey = $this->escape($key);

        return sprintf(
            '<label>%s <input type="text" name="%s[%s]" value="%s"></label>',
            $label,
            $namespace,
            $escapedKey,
            $value,
        );
    }

    /**
     * Safely convert a mixed value to string for form field rendering.
     */
    private function mixedToString(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return '';
    }

    /**
     * HTML-escape a value for safe output in attributes and content.
     */
    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
