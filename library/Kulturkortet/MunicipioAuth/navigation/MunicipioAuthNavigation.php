<?php

declare(strict_types=1);

namespace Municipio\Kulturkortet\MunicipioAuth\navigation;

use WpService\Contracts\AddQueryArg;
use WpService\Contracts\HomeUrl;
use WpService\Contracts\RemoveQueryArg;

class MunicipioAuthNavigation implements MunicipioAuthNavigationInterface
{
    /** @param list<string> $requestOnlyQueryArgs Parameters readable from the request but omitted from generated URLs. */
    public function __construct(
        private HomeUrl&AddQueryArg&RemoveQueryArg $wpService,
        private ?string $homeUrl = null,
        private array $requestOnlyQueryArgs = [],
    ) {}

    /** Returns the current page URL without request-only parameters. */
    public function getHomeUrl(): string
    {
        $url = $this->getRequestUrl();
        return $this->requestOnlyQueryArgs === []
            ? $url
            : $this->wpService->removeQueryArg($this->requestOnlyQueryArgs, $url);
    }

    /**
     * Returns the original page URL, including request-only parameters.
     * add_query_arg() without arguments returns the current request uri with its query string, so the
     * superglobal $_GET is not needed.
     */
    private function getRequestUrl(): string
    {
        return $this->homeUrl ?? $this->wpService->homeUrl($this->stripHomePath($this->wpService->addQueryArg([])));
    }

    /**
     * Remove the home path from a request uri, so that home_url() does not add it twice
     * on sites installed in a subdirectory (e.g. https://example.com/site/).
     *
     * @param string $requestUri The request uri, including the home path.
     * @return string The request uri relative to the home url.
     */
    private function stripHomePath(string $requestUri): string
    {
        $homePath = rtrim((string) parse_url($this->wpService->homeUrl(), PHP_URL_PATH), '/');

        if ($homePath === '' || ($requestUri !== $homePath && !preg_match('#^' . preg_quote($homePath, '#') . '[/?]#', $requestUri))) {
            return $requestUri;
        }

        return substr($requestUri, strlen($homePath)) ?: '/';
    }

    public function getModifiedHomeUrl(array $removeQueryArgs = [], array $addQueryArgs = []): string
    {
        $currentUrl = $this->getHomeUrl();

        // Remove specified query args
        foreach ($removeQueryArgs as $arg) {
            $currentUrl = $this->wpService->removeQueryArg($arg, $currentUrl);
        }

        // Add new query args
        if (!empty($addQueryArgs)) {
            $currentUrl = $this->wpService->addQueryArg($addQueryArgs, $currentUrl);
        }

        return $currentUrl;
    }

    public function getQueryParameter(string $name): ?string
    {
        // We need to parse the query parameters manually here since we want to avoid relying on WordPress's global $_GET
        $query = parse_url($this->getRequestUrl(), PHP_URL_QUERY) ?? '';
        $queryParams = [];
        parse_str($query, $queryParams);
        $value = $queryParams[$name] ?? null;
        return is_string($value) ? $value : null;
    }

    public function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit();
    }
}
