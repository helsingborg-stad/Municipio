<?php

declare(strict_types=1);

namespace Municipio\Helper;

use ComponentLibrary\Init;
use ComponentLibrary\Renderer\BladeService\BladeServiceFactory;
use HelsingborgStad\BladeService\BladeServiceInterface;
use Municipio\Styleguide\ComponentAssets\WordPressAssetEnqueuer;
use WeakMap;
use WpService\WpService;

/** Creates Blade services with the request's component asset enqueuer. */
class ComponentBladeService
{
    /**
     * Engines per asset enqueuer and view paths for the current request.
     *
     * ComponentLibrary\Init only reuses its own engines when no enqueuer is
     * given. Building an engine registers every component, so it is cached here.
     *
     * @var WeakMap<WordPressAssetEnqueuer, array<string, BladeServiceInterface>>|null
     */
    private static ?WeakMap $engines = null;

    public static function create(array $viewPaths, ?WpService $wpService = null): BladeServiceInterface
    {
        $enqueuer = WordPressAssetEnqueuer::instance();

        if ($enqueuer === null && $wpService !== null) {
            return (new BladeServiceFactory($wpService))->create($viewPaths);
        }

        if ($enqueuer === null) {
            return (new Init($viewPaths))->getEngine();
        }

        return self::getEngineForEnqueuer($enqueuer, $viewPaths);
    }

    /** Clear request-local engines. Primarily useful for isolated tests. */
    public static function clear(): void
    {
        self::$engines = null;
    }

    private static function getEngineForEnqueuer(
        WordPressAssetEnqueuer $enqueuer,
        array $viewPaths,
    ): BladeServiceInterface {
        self::$engines ??= new WeakMap();

        $enginesForEnqueuer = self::$engines[$enqueuer] ?? [];
        $viewPathsKey       = serialize($viewPaths);

        if (!array_key_exists($viewPathsKey, $enginesForEnqueuer)) {
            $enginesForEnqueuer[$viewPathsKey] = (new Init($viewPaths, $enqueuer))->getEngine();
            self::$engines[$enqueuer]          = $enginesForEnqueuer;
        }

        return $enginesForEnqueuer[$viewPathsKey];
    }
}
