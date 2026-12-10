<?php

declare(strict_types=1);

namespace Municipio\SchemaData\ExternalContent\Preview;

use Municipio\SchemaData\ExternalContent\Config\SourceConfigInterface;
use Municipio\SchemaData\ExternalContent\Exception\ExternalContentException;
use Municipio\SchemaData\ExternalContent\Filter\FilterDefinition\Contracts\FilterDefinition;
use Municipio\SchemaData\ExternalContent\Filter\Transforms\Contracts\FilterDefinitionToString;
use Municipio\SchemaData\ExternalContent\SourceReaders\HttpApi\ApiGET;
use Municipio\SchemaData\ExternalContent\SourceReaders\HttpApi\ApiResponse;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class TypesenseSourcePreviewTest extends TestCase
{
    #[TestDox('preview() returns matched count from the filtered search and total from an unfiltered search')]
    public function testPreviewReturnsCounts(): void
    {
        $api = $this->createApi([
            $this->response(['found' => 3, 'hits' => [['document' => ['@id' => 'a', 'name' => 'A', 'id' => '1']]]]),
            $this->response(['found' => 10, 'hits' => []]),
        ]);

        $result = (new TypesenseSourcePreview(new TypesenseSearch($api), $this->filterToParams('filter_by=' . rawurlencode('name:=A'))))->preview($this->config());

        $this->assertSame(10, $result->toArray()['total']);
        $this->assertSame(3, $result->toArray()['matched']);
        $this->assertSame('name:=A', $result->toArray()['query']);
        $this->assertSame([['name' => 'A', 'id' => 'a', 'data' => ['@id' => 'a', 'name' => 'A']]], $result->toArray()['samples']);
        $this->assertStringContainsString('filter_by=', $api->endpoints[0]);
        $this->assertStringNotContainsString('filter_by=', $api->endpoints[1]);
    }

    #[TestDox('preview() makes a single request when there is no filter')]
    public function testPreviewMakesOneRequestWithoutFilter(): void
    {
        $api    = $this->createApi([$this->response(['found' => 7, 'hits' => []])]);
        $result = (new TypesenseSourcePreview(new TypesenseSearch($api), $this->filterToParams('filter_by=')))->preview($this->config());

        $this->assertCount(1, $api->endpoints);
        $this->assertSame(7, $result->toArray()['total']);
        $this->assertSame(7, $result->toArray()['matched']);
    }

    #[TestDox('preview() throws with the status and message when Typesense responds with an error')]
    public function testPreviewThrowsOnErrorStatus(): void
    {
        $api = $this->createApi([$this->response(['message' => 'Forbidden'], 401)]);

        $this->expectException(ExternalContentException::class);
        $this->expectExceptionMessage('Typesense responded with status 401. Forbidden');

        (new TypesenseSourcePreview(new TypesenseSearch($api), $this->filterToParams('')))->preview($this->config());
    }

    #[TestDox('preview() throws when the filter can never match')]
    public function testPreviewThrowsWhenFilterCanNeverMatch(): void
    {
        $filterToParams = $this->createMock(FilterDefinitionToString::class);
        $filterToParams->method('transform')->willThrowException(new \InvalidArgumentException());

        $this->expectException(ExternalContentException::class);
        $this->expectExceptionMessage('The filter can never match any object.');

        (new TypesenseSourcePreview(new TypesenseSearch($this->createApi([])), $filterToParams))->preview($this->config());
    }

    #[TestDox('preview() wraps connection errors')]
    public function testPreviewWrapsConnectionErrors(): void
    {
        $api = new class implements ApiGET {
            public function get(string $endpoint): ApiResponse
            {
                throw new \RuntimeException('Could not resolve host');
            }
        };

        $this->expectException(ExternalContentException::class);
        $this->expectExceptionMessage('Could not connect to Typesense: Could not resolve host');

        (new TypesenseSourcePreview(new TypesenseSearch($api), $this->filterToParams('')))->preview($this->config());
    }

    private function config(): SourceConfigInterface
    {
        $config = $this->createMock(SourceConfigInterface::class);
        $config->method('getFilterDefinition')->willReturn($this->createMock(FilterDefinition::class));
        return $config;
    }

    private function filterToParams(string $params): FilterDefinitionToString
    {
        $filterToParams = $this->createMock(FilterDefinitionToString::class);
        $filterToParams->method('transform')->willReturn($params);
        return $filterToParams;
    }

    private function response(array $body, int $status = 200): ApiResponse
    {
        $response = $this->createMock(ApiResponse::class);
        $response->method('getStatusCode')->willReturn($status);
        $response->method('getRawBody')->willReturn(json_encode($body));
        return $response;
    }

    /**
     * @param ApiResponse[] $responses
     */
    private function createApi(array $responses): ApiGET
    {
        return new class ($responses) implements ApiGET {
            public array $endpoints = [];

            public function __construct(private array $responses) {}

            public function get(string $endpoint): ApiResponse
            {
                $this->endpoints[] = $endpoint;
                return array_shift($this->responses);
            }
        };
    }
}
