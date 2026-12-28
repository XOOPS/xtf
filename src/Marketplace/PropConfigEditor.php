<?php

declare(strict_types=1);

namespace Xtf\Marketplace;

use Xmf\Presentation\Widget\PropDefinition;
use Xmf\Presentation\Widget\WidgetDefinition;

/**
 * Auto-generates HTML form fields from XMF's #[Prop] attribute metadata.
 *
 * Reads PropSchema from a WidgetDefinition and produces ready-to-render
 * HTML inputs for each prop, using the correct input type per prop type.
 */
final class PropConfigEditor
{
    /**
     * Generate individual HTML form fields for each prop in the widget schema.
     *
     * @param array<string, mixed> $currentValues Override defaults
     * @return array<string, string> prop_name => HTML field (label + input)
     */
    public function fieldsForWidget(WidgetDefinition $definition, array $currentValues = []): array
    {
        $schema = $definition->propSchema();
        $fields = [];

        foreach ($schema->definitions() as $name => $prop) {
            $value = array_key_exists($name, $currentValues)
                ? $currentValues[$name]
                : $prop->default;

            $fields[$name] = $this->renderField($name, $prop, $value);
        }

        return $fields;
    }

    /**
     * Wrap all fields in a styled container div.
     *
     * @param array<string, mixed> $currentValues Override defaults
     */
    public function formForWidget(WidgetDefinition $definition, array $currentValues = []): string
    {
        $fields = $this->fieldsForWidget($definition, $currentValues);

        if ($fields === []) {
            return '<div class="xtf-prop-editor"></div>';
        }

        return '<div class="xtf-prop-editor">'
            . implode('', $fields)
            . '</div>';
    }

    private function renderField(string $name, PropDefinition $prop, mixed $value): string
    {
        $label = $this->renderLabel($name, $prop);
        $input = match ($prop->type) {
            'int'    => $this->renderNumber($name, $prop, $value),
            'bool'   => $this->renderCheckbox($name, $value),
            'select' => $this->renderSelect($name, $prop, $value),
            'text'   => $this->renderTextarea($name, $value),
            default  => $this->renderText($name, $value),
        };

        return $label . $input;
    }

    private function renderLabel(string $name, PropDefinition $prop): string
    {
        $labelText = $prop->label !== '' ? $prop->label : $name;

        return '<label for="widget_prop_' . $this->esc($name) . '">'
            . $this->esc($labelText)
            . '</label>';
    }

    private function renderText(string $name, mixed $value): string
    {
        return '<input type="text"'
            . ' id="widget_prop_' . $this->esc($name) . '"'
            . ' name="widget_prop[' . $this->esc($name) . ']"'
            . ' value="' . $this->esc($this->toStr($value)) . '"'
            . '>';
    }

    private function renderNumber(string $name, PropDefinition $prop, mixed $value): string
    {
        $html = '<input type="number"'
            . ' id="widget_prop_' . $this->esc($name) . '"'
            . ' name="widget_prop[' . $this->esc($name) . ']"'
            . ' value="' . $this->esc($this->toStr($value)) . '"';

        if ($prop->min !== null) {
            $html .= ' min="' . $prop->min . '"';
        }
        if ($prop->max !== null) {
            $html .= ' max="' . $prop->max . '"';
        }

        return $html . '>';
    }

    private function renderCheckbox(string $name, mixed $value): string
    {
        $checked = (bool) $value ? ' checked' : '';

        return '<input type="checkbox"'
            . ' id="widget_prop_' . $this->esc($name) . '"'
            . ' name="widget_prop[' . $this->esc($name) . ']"'
            . ' value="1"'
            . $checked
            . '>';
    }

    private function renderSelect(string $name, PropDefinition $prop, mixed $value): string
    {
        $strValue = $this->toStr($value);
        $html = '<select'
            . ' id="widget_prop_' . $this->esc($name) . '"'
            . ' name="widget_prop[' . $this->esc($name) . ']"'
            . '>';

        foreach ($prop->options as $option) {
            $escaped = $this->esc($option);
            $selected = ($option === $strValue) ? ' selected' : '';
            $html .= '<option value="' . $escaped . '"' . $selected . '>'
                . $escaped
                . '</option>';
        }

        $html .= '</select>';

        return $html;
    }

    private function renderTextarea(string $name, mixed $value): string
    {
        return '<textarea'
            . ' id="widget_prop_' . $this->esc($name) . '"'
            . ' name="widget_prop[' . $this->esc($name) . ']"'
            . '>'
            . $this->esc($this->toStr($value))
            . '</textarea>';
    }

    private function toStr(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_scalar($value) || $value instanceof \Stringable) {
            return (string) $value;
        }

        return '';
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
