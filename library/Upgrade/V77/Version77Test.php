<?php

declare(strict_types=1);

namespace Municipio\Upgrade\V77;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Contracts\DeleteOption;
use WpService\Contracts\GetOption;
use WpService\Contracts\UpdateOption;

class Version77Test extends TestCase
{
    private const LEGACY = [
        'options_show_date_published'     => ['project'],
        '_options_show_date_published'    => 'field_56cacd3332c2a',
        'options_show_date_updated'       => ['project', 'page'],
        'options_easy_reading_posttypes'  => ['page'],
        '_options_easy_reading_posttypes' => 'field_58eb9486a647a',
    ];

    #[TestDox('the lists become settings of each post type, with their field keys, and are deleted')]
    public function testListsAreMoved(): void
    {
        $service = $this->service(self::LEGACY);

        (new Version77($service))->upgradeToVersion();

        $this->assertSame([
            '_mun_post_type_project_show_date_published' => 'field_6941d2e4a7b10',
            'mun_post_type_project_show_date_published'  => '1',
            '_mun_post_type_project_show_date_updated'   => 'field_6941d2e4a7b11',
            'mun_post_type_project_show_date_updated'    => '1',
            '_mun_post_type_page_show_date_updated'      => 'field_6941d2e4a7b11',
            'mun_post_type_page_show_date_updated'       => '1',
            '_mun_post_type_page_easy_reading'           => 'field_6941d2e4a7b12',
            'mun_post_type_page_easy_reading'            => '1',
        ], $service->options);
    }

    #[TestDox('a setting already saved on the settings page is kept')]
    public function testSavedSettingIsKept(): void
    {
        $service = $this->service(self::LEGACY + ['mun_post_type_page_easy_reading' => '0']);

        (new Version77($service))->upgradeToVersion();

        $this->assertSame('0', $service->options['mun_post_type_page_easy_reading']);
    }

    #[TestDox('running the migration twice gives the same result')]
    public function testMigrationIsIdempotent(): void
    {
        $service = $this->service(self::LEGACY);

        (new Version77($service))->upgradeToVersion();
        $afterFirstRun = $service->options;
        (new Version77($service))->upgradeToVersion();

        $this->assertSame($afterFirstRun, $service->options);
    }

    #[TestDox('a failed write stops the migration before the lists are deleted')]
    public function testFailedWriteKeepsLists(): void
    {
        $service = $this->service(self::LEGACY, failWrites: true);

        try {
            (new Version77($service))->upgradeToVersion();
            $this->fail('Expected exception');
        } catch (\RuntimeException) {
        }

        $this->assertSame(self::LEGACY, $service->options);
    }

    private function service(array $options, bool $failWrites = false): GetOption&UpdateOption&DeleteOption
    {
        return new class ($options, $failWrites) implements GetOption, UpdateOption, DeleteOption {
            public function __construct(public array $options, private bool $failWrites)
            {
            }

            public function getOption(string $option, mixed $defaultValue = false): mixed
            {
                return $this->options[$option] ?? $defaultValue;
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
        };
    }
}
