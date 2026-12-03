<?php

namespace Municipio\PostObject\BackwardsCompatibility;

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class LegacyPropertyAccessReporterTest extends TestCase
{
    #[TestDox('triggers a deprecation that names the replacement method')]
    public function testTriggersDeprecationNamingReplacement()
    {
        $wpService = $this->getWpService();

        (new LegacyPropertyAccessReporter($wpService))->report('postTitleFiltered');

        [$functionName, $message, $errorLevel] = $wpService->methodCalls['wpTriggerError'][0];
        $this->assertStringContainsString('postTitleFiltered', $message);
        $this->assertStringContainsString('getTitle()', $message);
        $this->assertEquals(E_USER_DEPRECATED, $errorLevel);
    }

    #[TestDox('says that no replacement exists for properties without one')]
    public function testSaysNoReplacementExists()
    {
        $wpService = $this->getWpService();

        (new LegacyPropertyAccessReporter($wpService))->report('readingTime');

        $this->assertStringContainsString('no replacement', $wpService->methodCalls['wpTriggerError'][0][1]);
    }

    #[TestDox('reports each property only once')]
    public function testReportsEachPropertyOnlyOnce()
    {
        $wpService = $this->getWpService();
        $reporter  = new LegacyPropertyAccessReporter($wpService);

        $reporter->report('permalink');
        $reporter->report('permalink');
        $reporter->report('excerpt');

        $this->assertCount(2, $wpService->methodCalls['wpTriggerError']);
    }

    #[TestDox('does not report when the notice filter returns false')]
    public function testDoesNotReportWhenFilterReturnsFalse()
    {
        $wpService = $this->getWpService(enabled: false);

        (new LegacyPropertyAccessReporter($wpService))->report('permalink');

        $this->assertArrayNotHasKey('wpTriggerError', $wpService->methodCalls);
        $this->assertEquals(
            LegacyPropertyAccessReporter::NOTICE_FILTER_NAME,
            $wpService->methodCalls['applyFilters'][0][0]
        );
    }

    private function getWpService(bool $enabled = true): FakeWpService
    {
        return new FakeWpService(['applyFilters' => $enabled]);
    }
}
