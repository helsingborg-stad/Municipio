<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Acf;

use Municipio\SchemaData\ExternalContent\Config\LegacyFilterRules;
use WpService\Contracts\__;
use WpService\Contracts\EscAttr;
use WpService\Contracts\EscHtml;
use WpService\Contracts\GetOption;
use WpUtilService\Features\Enqueue\EnqueueManagerInterface;

/**
 * ACF field type for external content filter rules.
 *
 * Shows rule groups like the ACF location rules: every rule is a row with a property
 * path, an operator and a value, rules within a group are combined with "or", and
 * groups are combined with "and". The value is stored as one array, see FilterRulesValue.
 */
class FilterRulesField extends \acf_field
{
    public const TYPE = 'external_content_filter_rules';

    /**
     * Constructor.
     */
    public function __construct(
        private EscAttr&EscHtml&GetOption&__ $wpService,
        private EnqueueManagerInterface $enqueue,
    ) {
        $this->name     = self::TYPE;
        $this->label    = $this->wpService->__('External content filter rules', 'municipio');
        $this->category = 'advanced';
        $this->defaults = [];
        $this->public   = false;

        parent::__construct();
    }

    /**
     * Renders the field.
     *
     * @param array $field The ACF field.
     */
    public function render_field($field) // phpcs:ignore PSR1.Methods.CamelCapsMethodName
    {
        echo $this->renderField((string) $field['name'], FilterRulesValue::normalize($field['value'] ?? []));
    }

    /**
     * Gets the HTML of the field.
     *
     * The script adds and removes rows by cloning the rule template and renumbers the
     * input names after the hidden input, which always submits the field even when it
     * has no rules.
     *
     * @param string $name The input name of the field.
     * @param array $groups The normalized value.
     * @return string
     */
    public function renderField(string $name, array $groups): string
    {

        $html = sprintf(
            '<div class="mun-filter-rules" data-first-heading="%s" data-and-heading="%s">',
            $this->wpService->escAttr($this->wpService->__('Import objects if', 'municipio')),
            $this->wpService->escAttr($this->wpService->__('and', 'municipio'))
        );
        $html .= sprintf('<input type="hidden" name="%s" value="">', $this->wpService->escAttr($name));
        $html .= '<div class="mun-filter-rules__groups">';

        foreach ($groups as $groupIndex => $rules) {
            $html .= '<div class="mun-filter-rules__group">';
            $html .= sprintf(
                '<h4 class="mun-filter-rules__heading">%s</h4>',
                $this->wpService->escHtml($groupIndex === 0 ? $this->wpService->__('Import objects if', 'municipio') : $this->wpService->__('and', 'municipio'))
            );
            $html .= '<table class="mun-filter-rules__rules"><tbody>';
            foreach ($rules as $ruleIndex => $rule) {
                $html .= $this->renderRule("{$name}[{$groupIndex}][{$ruleIndex}]", $rule);
            }
            $html .= '</tbody></table></div>';
        }

        $html .= '</div>';
        $html .= sprintf(
            '<h4 class="mun-filter-rules__heading mun-filter-rules__add-heading"%s>%s</h4>',
            $groups === [] ? ' hidden' : '',
            $this->wpService->escHtml($this->wpService->__('and', 'municipio'))
        );
        $html .= sprintf(
            '<button type="button" class="button mun-filter-rules__add-group">%s</button>',
            $this->wpService->escHtml($this->wpService->__('Add rule group', 'municipio'))
        );
        $html .= '<template class="mun-filter-rules__rule-template">';
        $html .= $this->renderRule(null, ['property_path' => '', 'operator' => 'EQUALS', 'value' => '']);
        $html .= '</template></div>';

        return $html;
    }

    /**
     * Gets the HTML of one rule row.
     *
     * @param string|null $prefix The input name prefix, or null for the template.
     * @param array{property_path: string, operator: string, value: string} $rule
     * @return string
     */
    private function renderRule(?string $prefix, array $rule): string
    {
        $attr = fn(string $text): string => $this->wpService->escAttr($text);
        $name = fn(string $key): string => $prefix === null ? '' : sprintf(' name="%s"', $attr("{$prefix}[{$key}]"));

        $options = '';
        foreach ($this->getOperatorLabels() as $operator => $label) {
            $options .= sprintf(
                '<option value="%s"%s>%s</option>',
                $attr($operator),
                $operator === $rule['operator'] ? ' selected' : '',
                $this->wpService->escHtml($label)
            );
        }

        return '<tr class="mun-filter-rules__rule">'
            . sprintf(
                '<td><input type="text" data-key="property_path"%s value="%s" placeholder="%s" aria-label="%s"></td>',
                $name('property_path'),
                $attr($rule['property_path']),
                $attr($this->wpService->__('Property path, e.g. @type', 'municipio')),
                $attr($this->wpService->__('Property path', 'municipio'))
            )
            . sprintf(
                '<td><select data-key="operator"%s aria-label="%s">%s</select></td>',
                $name('operator'),
                $attr($this->wpService->__('Operator', 'municipio')),
                $options
            )
            . sprintf(
                '<td><input type="text" data-key="value"%s value="%s" placeholder="%s" aria-label="%s"></td>',
                $name('value'),
                $attr($rule['value']),
                $attr($this->wpService->__('Value', 'municipio')),
                $attr($this->wpService->__('Value', 'municipio'))
            )
            . sprintf(
                '<td class="mun-filter-rules__actions"><button type="button" class="button mun-filter-rules__add-rule">%s</button>'
                . '<button type="button" class="mun-filter-rules__remove-rule" aria-label="%s">'
                . '<span class="dashicons dashicons-remove" aria-hidden="true"></span></button></td>',
                $this->wpService->escHtml($this->wpService->__('or', 'municipio')),
                $attr($this->wpService->__('Remove rule', 'municipio'))
            )
            . '</tr>';
    }

    /**
     * Gets the translated operator labels.
     *
     * @return array<string, string>
     */
    private function getOperatorLabels(): array
    {
        return [
            'EQUALS'       => $this->wpService->__('is equal to', 'municipio'),
            'NOT_EQUALS'   => $this->wpService->__('is not equal to', 'municipio'),
            'CONTAINS'     => $this->wpService->__('contains words', 'municipio'),
            'NOT_CONTAINS' => $this->wpService->__('does not contain words', 'municipio'),
        ];
    }

    /**
     * Normalizes the value when it is loaded.
     *
     * Until the V75 upgrade has run, the rules are only stored in the legacy format.
     * They are shown converted to groups, so saving the settings keeps them.
     */
    public function load_value($value, $postId, $field) // phpcs:ignore PSR1.Methods.CamelCapsMethodName
    {
        if ($value === null) {
            $value = $this->getLegacyFilterGroups($postId, $field) ?? [];
        }

        return FilterRulesValue::normalize($value);
    }

    /**
     * Gets the legacy rules of the source row the field belongs to, as filter rule groups.
     *
     * @param mixed $postId The ACF post id.
     * @param array $field The field, named after its row, e.g. external_content_sources_0_filters.
     * @return array|null The groups, or null if there are no legacy rules.
     */
    private function getLegacyFilterGroups(mixed $postId, array $field): ?array
    {
        $name   = (string) ($field['name'] ?? '');
        $suffix = '_filters';

        if (!in_array($postId, ['option', 'options'], true) || !str_ends_with($name, $suffix)) {
            return null;
        }

        return (new LegacyFilterRules($this->wpService))
            ->getFilterGroups('options_' . substr($name, 0, -strlen($suffix)));
    }

    /**
     * Normalizes the value before it is saved.
     */
    public function update_value($value, $postId, $field) // phpcs:ignore PSR1.Methods.CamelCapsMethodName
    {
        return FilterRulesValue::normalize($value);
    }

    /**
     * Requires a property path in every rule.
     */
    public function validate_value($valid, $value, $field, $input) // phpcs:ignore PSR1.Methods.CamelCapsMethodName
    {
        if ($valid === true && FilterRulesValue::hasRuleWithoutPropertyPath($value)) {
            return $this->wpService->__('Every rule needs a property path.', 'municipio');
        }

        return $valid;
    }

    /**
     * Adds the script and styles of the field type.
     */
    public function input_admin_enqueue_scripts() // phpcs:ignore PSR1.Methods.CamelCapsMethodName
    {
        $this->enqueue
            ->add('css/external-content-filter-rules.css')
            ->add('js/external-content-filter-rules.js');
    }
}
