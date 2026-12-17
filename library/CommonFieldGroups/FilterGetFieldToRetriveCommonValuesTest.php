<?php

declare(strict_types=1);

namespace Municipio\CommonFieldGroups;

use AcfService\Implementations\FakeAcfService;
use Municipio\CommonFieldGroups\SubFieldValueResolver\SubFieldValueResolverInterface;
use Municipio\Helper\SiteSwitcher\SiteSwitcherInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

/**
 * Tests registration of filters that retrieve common field values.
 */
class FilterGetFieldToRetriveCommonValuesTest extends TestCase
{
    #[TestDox('It initializes common field overrides after ACF fields are imported on a subsite.')]
    public function testAddHooksRegistersInitActionAfterAcfFieldImportOnSubsite(): void
    {
        $wpService = new FakeWpService([
            'isMainSite' => false,
            'addAction'  => true,
        ]);
        $instance  = $this->createInstance($wpService);

        $instance->addHooks();

        static::assertSame('init', $wpService->methodCalls['addAction'][0][0]);
        static::assertSame([$instance, 'initializeFieldsToFilter'], $wpService->methodCalls['addAction'][0][1]);
        static::assertSame(15, $wpService->methodCalls['addAction'][0][2]);
    }

    #[TestDox('It defers the source-site check until ACF fields have been imported on the main site.')]
    public function testAddHooksRegistersActionOnMainSite(): void
    {
        $wpService = new FakeWpService([
            'isMainSite' => true,
            'addAction'  => true,
        ]);
        $instance  = $this->createInstance($wpService);

        $instance->addHooks();

        static::assertSame('init', $wpService->methodCalls['addAction'][0][0]);
        static::assertSame([$instance, 'initializeFieldsToFilter'], $wpService->methodCalls['addAction'][0][1]);
        static::assertSame(15, $wpService->methodCalls['addAction'][0][2]);
    }

    #[TestDox('It switches to each source site once and resolves ACF values through a single filter.')]
    public function testSwitchesOncePerSourceSiteAndRegistersSingleAcfFilter(): void
    {
        $wpService = new FakeWpService([
            'isMainSite'    => false,
            'getMainSiteId' => 1,
            'addFilter'     => true,
            'getOption'     => fn(string $key): string => 'value-of-' . $key,
        ]);

        $acfService = new class ([]) extends FakeAcfService {
            public $acfGetFields;
        };
        $acfService->acfGetFields = static fn(string $groupId): array => [
            ['name' => $groupId . '_a', 'type' => 'text'],
            ['name' => $groupId . '_b', 'type' => 'text'],
        ];

        $config = $this->createStub(CommonFieldGroupsConfigInterface::class);
        $config->method('getOptionsSelectFieldKey')->willReturn('group');
        $config->method('getAcfFieldGroupsToFilter')->willReturn([['group' => 'g1'], ['group' => 'g2']]);
        $config->method('getSourceSiteId')->willReturn(1);

        $siteSwitcher = $this->createMock(SiteSwitcherInterface::class);
        $siteSwitcher->expects($this->once())
            ->method('runInSite')
            ->with(1, $this->anything())
            ->willReturnCallback(static fn(int $siteId, callable $callable) => $callable());

        $instance = new FilterGetFieldToRetriveCommonValues(
            $wpService,
            $acfService,
            $siteSwitcher,
            $config,
            $this->createStub(SubFieldValueResolverInterface::class),
        );

        $instance->initializeFieldsToFilter();

        $acfFilters = array_values(array_filter(
            $wpService->methodCalls['addFilter'],
            static fn(array $call): bool => $call[0] === 'acf/pre_load_value',
        ));

        static::assertCount(1, $acfFilters);
        static::assertSame('value-of-options_g2_b', $instance->preLoadValue(null, 'options', ['name' => 'g2_b']));
        static::assertSame('local', $instance->preLoadValue('local', 'options', ['name' => 'unmanaged']));
    }

    #[TestDox('It lets the last configured group win when sources are interleaved.')]
    public function testLastConfiguredGroupWinsWithInterleavedSources(): void
    {
        $currentSite = 0;
        $wpService   = new FakeWpService([
            'isMainSite'    => false,
            'getMainSiteId' => 1,
            'addFilter'     => true,
            'getOption'     => function (string $key) use (&$currentSite): string {
                return $key . '@site-' . $currentSite;
            },
        ]);

        $acfService = new class ([]) extends FakeAcfService {
            public $acfGetFields;
        };
        $acfService->acfGetFields = static fn(string $groupId): array => [['name' => 'shared', 'type' => 'text']];

        $config = $this->createStub(CommonFieldGroupsConfigInterface::class);
        $config->method('getOptionsSelectFieldKey')->willReturn('group');
        $config->method('getAcfFieldGroupsToFilter')->willReturn([
            ['group' => 'g1', 'site' => 2],
            ['group' => 'g2', 'site' => 3],
            ['group' => 'g3', 'site' => 2],
        ]);
        $config->method('getSourceSiteId')->willReturnCallback(static fn(array $group): int => $group['site']);

        $siteSwitcher = $this->createMock(SiteSwitcherInterface::class);
        $siteSwitcher->expects($this->exactly(2))
            ->method('runInSite')
            ->willReturnCallback(function (int $siteId, callable $callable) use (&$currentSite) {
                $currentSite = $siteId;
                return $callable();
            });

        $instance = new FilterGetFieldToRetriveCommonValues(
            $wpService,
            $acfService,
            $siteSwitcher,
            $config,
            $this->createStub(SubFieldValueResolverInterface::class),
        );

        $instance->initializeFieldsToFilter();

        static::assertSame('options_shared@site-2', $instance->preLoadValue(null, 'options', ['name' => 'shared']));
    }

    /**
     * Create the subject with isolated dependencies.
     */
    private function createInstance(FakeWpService $wpService): FilterGetFieldToRetriveCommonValues
    {
        return new FilterGetFieldToRetriveCommonValues(
            $wpService,
            new FakeAcfService([]),
            $this->createStub(SiteSwitcherInterface::class),
            $this->createStub(CommonFieldGroupsConfigInterface::class),
            $this->createStub(SubFieldValueResolverInterface::class),
        );
    }
}
