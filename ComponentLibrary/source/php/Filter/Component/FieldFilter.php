<?php

namespace ComponentLibrary\Filter\Component;

/** Applies component-specific filters to each eligible view data field. */
final class FieldFilter extends AbstractComponentFilter
{
    /** @param callable $synchronize Reconciles the filtered data with its previous state. */
    public function __construct(private string $filterName, private $synchronize) {}

    /** @var array<string, array<string, string>> Hook names keyed by filter name and field key. */
    private static array $hookNameCache = [];

    /** @inheritDoc */
    protected function filter(array $value): array
    {
        foreach ($value as $key => $item) {
            if (in_array($key, ['data', 'classes', 'class'], true)) {
                continue;
            }
            $hookName = self::$hookNameCache[$this->filterName][$key] ?? null;
            if ($hookName === null) {
                $hookName = $this->filterName . DIRECTORY_SEPARATOR . ucfirst((string) $key);
                self::$hookNameCache[$this->filterName][$key] = $hookName;
            }

            // With nothing hooked, apply_filters() returns the value unchanged and
            // re-synchronizing unchanged data is a no-op, so the call can be skipped.
            if (!$this->hasHook($hookName)) {
                continue;
            }

            $before = $value;
            $value[$key] = apply_filters(
                $hookName,
                $value[$key],
                $value['context'] ?? [],
            );
            $value = ($this->synchronize)($value, $before);
        }

        return $value;
    }

    /** Whether a callback (or an "all" hook) is registered for the hook name. */
    private function hasHook(string $hookName): bool
    {
        if (!function_exists('has_filter')) {
            return true;
        }

        return has_filter($hookName) !== false || has_filter('all') !== false;
    }
}
