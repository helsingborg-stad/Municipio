<?php

namespace ComponentLibrary\Component\Date;

use ComponentLibrary\Cache\CacheInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Class Date
 * Handles various date-related actions like formatting, calculating time since/until, and tooltip generation.
 */
class DateTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\TestDox('class can be instantiated')]
    public function testCanBeCreated()
    {
        $instance = new Date(
            $this->getDefaultData(),
            $this->getCacheMock(),
            new \ComponentLibrary\Helper\TagSanitizer(),
        );
        $this->assertInstanceOf(Date::class, $instance);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('can be instantiated with a valid timestamp')]
    public function testCanBeCreatedWithValidTimestamp()
    {
        $data = $this->getDefaultData();
        $data['timestamp'] = '2021-01-01';

        $instance = new Date($data, $this->getCacheMock(), new \ComponentLibrary\Helper\TagSanitizer());

        $this->assertEquals('2021-01-01', $instance->getData()['refinedDate']);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('can be instantiated with literal date')]
    public function testCanBeCreatedWithLiteralDate()
    {
        $data = $this->getDefaultData();
        $data['timestamp'] = 'Monday, 27 January 2025';

        $instance = new Date($data, $this->getCacheMock(), new \ComponentLibrary\Helper\TagSanitizer());

        $this->assertEquals('2025-01-27', $instance->getData()['refinedDate']);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('can not be instantiated with literal date in other language than English')]
    public function testCanNotBeCreatedWithLiteralDateInOtherLanguageThanEnglish()
    {
        $data = $this->getDefaultData();
        $data['timestamp'] = 'Måndag, 27 Januari 2025';

        $instance = new Date($data, $this->getCacheMock(), new \ComponentLibrary\Helper\TagSanitizer());

        $this->assertEquals('-', $instance->getData()['refinedDate']);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('can be instantiated with unix timestamp')]
    public function testCanBeCreatedWithUnixTimestamp()
    {
        $data = $this->getDefaultData();
        $data['timestamp'] = strtotime('2021-01-01');

        $instance = new Date($data, $this->getCacheMock(), new \ComponentLibrary\Helper\TagSanitizer());

        $this->assertEquals('2021-01-01', $instance->getData()['refinedDate']);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('handles timesince action')]
    public function testHandlesTimesinceAction()
    {
        $data = $this->getDefaultData();
        $data['action'] = 'timesince';
        $data['timestamp'] = time();

        $instance = new Date($data, $this->getCacheMock(), new \ComponentLibrary\Helper\TagSanitizer());

        $this->assertStringContainsString('just now', $instance->getData()['refinedDate']);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('calculates time since correctly')]
    public function testCalculatesTimeSinceCorrectly()
    {
        $data = $this->getDefaultData();
        $data['action'] = 'timesince';
        $data['timestamp'] = strtotime('-1 hour');

        $instance = new Date($data, $this->getCacheMock(), new \ComponentLibrary\Helper\TagSanitizer());

        $this->assertStringContainsString('1 hour', $instance->getData()['refinedDate']);
    }

    #[\PHPUnit\Framework\Attributes\TestDox('allows custom format')]
    #[\PHPUnit\Framework\Attributes\DataProvider('formatProvider')]
    public function testAllowsCustomFormat($timestamp, $format, $result)
    {
        $data = $this->getDefaultData();
        $data['timestamp'] = $timestamp;
        $data['format'] = $format;

        $instance = new Date($data, $this->getCacheMock(), new \ComponentLibrary\Helper\TagSanitizer());

        $this->assertEquals($result, $instance->getData()['refinedDate']);
    }

    public static function formatProvider(): array
    {
        return [
            'F j, Y' => [
                'timestamp' => strtotime('2021-01-01'),
                'format' => 'F j, Y',
                'result' => 'January 1, 2021',
            ],
            'Y-m-d' => [
                'timestamp' => strtotime('2021-01-01'),
                'format' => 'Y-m-d',
                'result' => '2021-01-01',
            ],
            'Y-m-d H:i:s' => [
                'timestamp' => strtotime('2021-01-01 12:00:00'),
                'format' => 'Y-m-d H:i:s',
                'result' => '2021-01-01 12:00:00',
            ],
        ];
    }

    private function getDefaultData(): array
    {
        return [
            'format' => 'Y-m-d',
            'region' => 'SE',
            'timezone' => 'Europe/Stockholm',
            'timestamp' => time(),
            'action' => 'formatDate',
        ];
    }

    private function getCacheMock(): CacheInterface|MockObject
    {
        return $this->getMockBuilder(CacheInterface::class)->getMock();
    }
}
