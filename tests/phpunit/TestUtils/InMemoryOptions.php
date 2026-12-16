<?php

declare(strict_types=1);

namespace Municipio\TestUtils;

use WpService\Contracts\DeleteOption;
use WpService\Contracts\GetOption;
use WpService\Contracts\GetOptions;
use WpService\Contracts\UpdateOption;

/**
 * In-memory options for tests. The options are public so tests can check what was stored.
 */
final class InMemoryOptions implements GetOption, GetOptions, UpdateOption, DeleteOption
{
    /**
     * @param array<string, mixed> $options The stored options.
     * @param bool $failWrites Whether every write fails, as updateOption() does when the database refuses it.
     */
    public function __construct(public array $options = [], private bool $failWrites = false)
    {
    }

    public function getOption(string $option, mixed $defaultValue = false): mixed
    {
        return $this->options[$option] ?? $defaultValue;
    }

    public function getOptions(array $options): array
    {
        return array_combine($options, array_map(fn($name) => $this->options[$name] ?? false, $options));
    }

    public function updateOption(string $option, mixed $value, bool|null $autoload = null): bool
    {
        if ($this->failWrites) {
            return false;
        }

        $this->options[$option] = $value;
        return true;
    }

    public function deleteOption(string $option): bool
    {
        $existed = array_key_exists($option, $this->options);
        unset($this->options[$option]);
        return $existed;
    }
}
