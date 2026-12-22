<?php

namespace ComponentLibrary;

use ComponentLibrary\Assets\AssetEnqueuerInterface;
use ComponentLibrary\Cache\CacheInterface;
use ComponentLibrary\ComponentConfiguration\ComponentConfig;
use ComponentLibrary\ComponentConfiguration\ComponentDataReflector;
use ComponentLibrary\Helper\TagSanitizerInterface;
use HelsingborgStad\BladeService\BladeServiceInterface;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ComponentSlot;
use Throwable;

class Register
{
    private static $cache = [
        'fileExists' => [],
        'fileGetContents' => [],
        'glob' => [],
    ];

    /**
     * Allowed data classes per root data class, keyed by class name.
     *
     * @var array<string, array<int, string>>
     */
    private static array $allowedDataClassesCache = [];

    public $data;
    public $cachePath = '';
    public $viewPaths = [];
    public $controllerPaths = [];
    private $reservedNames = ['data', 'class', 'list', 'lang'];
    private $controllers = [];
    private array $trustedComponentConfigPaths = [];
    private ?ComponentDataReflector $dataReflector = null;

    public function __construct(
        private BladeServiceInterface $blade,
        private CacheInterface $componentCache,
        private TagSanitizerInterface $tagSanitizer,
        private ?AssetEnqueuerInterface $assetEnqueuer = null,
    ) {}

    /**
     * Add a new component to the system.
     *
     * @param string $slug The unique identifier for the component.
     * @param array $defaultArgs The default arguments for the component.
     * @param string|null $view The optional view name for the component.
     * @throws \Exception if the provided slug is reserved or invalid.
     */
    public function add($slug, $defaultArgs, $argsTypes = false, $view = null, array $metadata = [])
    {
        //Create utility data object
        if (is_null($this->data)) {
            $this->data = (object) array();
        }

        //Prohibit reserved names
        if (in_array($slug, $this->reservedNames)) {
            throw new \Exception(
                'Invalid slug ('
                . $slug
                . ') provided, cannot be used as a view name since it is reserved for internal purposes.',
            );
        }

        //Get view name
        $view = $this->getViewName($slug, $view);

        //Adds to full object
        $this->data->{$slug} = (object) array(
            'slug' => (string) $slug,
            'args' => (object) $defaultArgs,
            'view' => (string) $slug . DIRECTORY_SEPARATOR . $view,
            'controller' => (string) $slug,
            'argsTypes' => (object) $argsTypes,
            'dataClass' => $metadata['dataClass'] ?? null,
            'dependency' => $metadata['dependency'] ?? [],
        );

        $this->blade->registerComponentDirective(ucfirst($slug) . '.' . $slug, $slug);
        $this->registerViewComposer($this->data->{$slug});
    }

    /**
     * Appends the controller path object
     *
     * @return string The updated object with controller paths
     */
    public function addControllerPath($path, $prepend = true): array
    {
        //Sanitize path
        $path = rtrim($path, '/');

        //A newly added path may override a previously resolved controller.
        $this->controllers = [];

        //Push to location array
        if ($prepend === true) {
            if (array_unshift($this->controllerPaths, $path)) {
                return $this->controllerPaths;
            }
        } else {
            if (array_push($this->controllerPaths, $path)) {
                return $this->controllerPaths;
            }
        }

        //Error if something went wrong
        throw new \Exception('Error appending controller path: ' . $path);
    }

    /**
     * Registers components directory
     *
     * @return string The slugs of all registered components
     */
    public function registerInternalComponents($path): array
    {
        //Declare
        $result = array();

        //Sanitize path
        $path = rtrim($path, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $basePath = $path . '*';
        $this->trustedComponentConfigPaths[] = $path;
        $this->trustedComponentConfigPaths = array_values(array_unique($this->trustedComponentConfigPaths));

        //Glob
        $locations = $this->cachedGlob($basePath);

        //Loop over each path
        if (is_array($locations) && !empty($locations)) {
            foreach ($locations as $path) {
                //Locate config file
                $config = $this->readConfigFile(
                    $this->getConfigFilePath($path),
                );

                //Register the component
                $this->add(
                    $config['slug'],
                    $config['default'] ?? [],
                    $config['types'] ?? (object) [],
                    $config['view'] ?? $config['slug'] . '.blade.php',
                    [
                        'dataClass' => $config['data'] ?? null,
                        'dependency' => $config['dependency'] ?? [],
                    ],
                );

                //Log
                $result[] = $config['slug'];
            }
        }

        return $result;
    }

    public function getEngine()
    {
        return $this->blade;
    }

    /**
     * Use defined view or, generate from slug
     *
     * @return string The view name included filetype
     */
    private function getViewName($slug, $view = null): string
    {
        if (is_null($view)) {
            $view = $slug . '.blade.php';
        }
        return $view;
    }

    public function registerViewComposer(object $component)
    {
        try {
            $this->blade->registerComponent(
                ucfirst($component->slug) . '.' . $component->slug,
                function ($view) use ($component) {
                    $this->assetEnqueuer?->enqueueComponent($component->slug, (array) $component->dependency);
                    $dataClass = is_string($component->dataClass ?? null) ? $component->dataClass : null;

                    $controllerName = $this->camelCase(
                        $this->cleanViewName($component->slug),
                    );

                    $allowedDataClasses = $this->getAllowedDataClasses($dataClass);
                    $viewData = $this->normalizeComponentInput(
                        $this->accessProtected($view, 'data'),
                        $allowedDataClasses,
                    );

                    $view->with($this->getComposedControllerArgs(
                        $component,
                        $viewData,
                        $allowedDataClasses,
                        $controllerName,
                        $dataClass,
                    ));
                },
            );
        } catch (\Throwable $e) {
            // Log error instead of echoing to prevent output in wrong order
            if (function_exists('error_log')) {
                error_log(
                    'ComponentLibrary: Error in registerViewComposer for component "' . $component->slug . '": '
                        . $e->getMessage(),
                );
            }
            // Re-throw to allow proper error handling
            throw $e;
        }
    }

    /**
     * Validates normalized view data and resolves the controller data for a view composer.
     *
     * @param object $component The registered component.
     * @param mixed $viewData The view data, normalized against $allowedDataClasses.
     * @param array<int, string> $allowedDataClasses The allowed data classes for the component.
     * @param string $controllerName The controller name.
     * @param string|null $dataClass The typed data class.
     * @return array
     */
    private function getComposedControllerArgs(
        object $component,
        $viewData,
        array $allowedDataClasses,
        string $controllerName,
        ?string $dataClass,
    ): array {
        if (!is_array($viewData)) {
            $this->handleTypingsErrors($viewData, $component->argsTypes, $component->slug, $dataClass);

            return (array) $this->getControllerArgs(
                array_merge((array) $component->args, (array) $viewData),
                $controllerName,
                $dataClass,
            );
        }

        // The view data is already normalized against the same allow-list, and
        // normalization is idempotent, so it is not normalized again here.
        $this->reportTypingsErrors($viewData, $component->argsTypes, $component->slug);

        return $this->buildControllerArgs(
            array_merge(
                (array) $this->normalizeComponentInput((array) $component->args, $allowedDataClasses),
                $viewData,
            ),
            $controllerName,
            $dataClass,
        );
    }

    /**
     * Handle typing errors for the given view data and arguments types.
     *
     * @param array|object $viewData The view data to check for typing errors.
     * @param array|object|false $argsTypes The expected argument types for each key in the view data.
     * @param string $componentSlug The slug of the component being checked.
     * @return void
     */
    public function handleTypingsErrors($viewData, $argsTypes, $componentSlug, ?string $dataClass = null)
    {
        $dataClass = $dataClass ?? (is_object($viewData) ? get_class($viewData) : null);
        $viewData = $this->normalizeComponentInput(
            $viewData,
            $this->getAllowedDataClasses($dataClass),
        );

        $this->reportTypingsErrors($viewData, $argsTypes, $componentSlug);
    }

    /**
     * Reports typing errors for already normalized view data.
     *
     * @param mixed $viewData The normalized view data.
     * @param array|object|false $argsTypes The expected argument types for each key in the view data.
     * @param string $componentSlug The slug of the component being checked.
     * @return void
     */
    private function reportTypingsErrors($viewData, $argsTypes, $componentSlug): void
    {
        if ($this->shouldHideTypingsErrors()) {
            return;
        }

        if (empty((array) $argsTypes) || empty($viewData) && !is_array($viewData)) {
            return;
        }

        foreach ($viewData as $key => $value) {
            if (is_object($argsTypes) && isset($argsTypes->{$key})) {
                $types = explode('|', $argsTypes->{$key});

                if (!$this->matchesAnyExpectedType($value, $types)) {
                    $this->triggerError(
                        'The parameter <b>"'
                        . $key
                        . '"</b> in the <b>'
                        . $componentSlug
                        . '</b> component should be of type <b>"'
                        . $argsTypes->{$key}
                        . '"</b> but was received as type <b>"'
                        . $this->getDisplayType($value)
                        . '"</b>.',
                    );
                }
            } elseif (
                !in_array($key, [
                    '__laravel_slots',
                    'slot',
                    'id',
                    'classList',
                    'context',
                    'attributeList',
                    'baseClass',
                    'lang',
                    'isBlock',
                    'isShortcode',
                ])
                && !(is_object($value) && $value instanceof ComponentSlot)
            ) {
                $this->triggerError(
                    'The parameter <b>"'
                    . $key
                    . '"</b> is not recognized in the component <b>"'
                    . $componentSlug
                    . '"</b>',
                );
            }
        }
    }

    /**
     * Determines whether typing errors should be hidden.
     *
     * @return bool Returns true if typing errors should be hidden, false otherwise.
     */
    private function shouldHideTypingsErrors()
    {
        return defined('WP_ENVIRONMENT_TYPE') && WP_ENVIRONMENT_TYPE === 'production' || defined('WP_CLI');
    }

    /**
     * Triggers a user warning error with the specified message.
     *
     * @param string $message The error message.
     * @return void
     */
    private function triggerError($message = '')
    {
        trigger_error($message, E_USER_WARNING);
    }

    /**
     * Proxy for accessing provate props
     *
     * @return string Array of values
     */
    public function accessProtected($obj, $prop)
    {
        $reflection = new \ReflectionClass($obj);
        $property = $reflection->getProperty($prop);
        return $property->getValue($obj);
    }

    /**
     * Get data from controller
     *
     * @return string Array of controller data
     */
    public function getControllerArgs($data, $controllerName, ?string $dataClass = null): array
    {
        $dataClass = $dataClass ?? (is_object($data) ? get_class($data) : null);
        $data = $this->normalizeComponentInput(
            $data,
            $this->getAllowedDataClasses($dataClass),
        );

        return $this->buildControllerArgs($data, $controllerName, $dataClass);
    }

    /**
     * Runs the component controller for already normalized data.
     *
     * @param mixed $data The normalized component data.
     * @param string $controllerName The controller name.
     * @param string|null $dataClass The typed data class.
     * @return array
     */
    private function buildControllerArgs($data, $controllerName, ?string $dataClass): array
    {
        if (is_string($dataClass) && is_array($data)) {
            $data = array_merge(
                $this->getDataReflector()->getDefaultArguments($dataClass),
                $data,
            );
        }

        if (!array_key_exists($controllerName, $this->controllers)) {
            $controllerLocation = $this->locateController(ucfirst($controllerName));
            $this->controllers[$controllerName] = $controllerLocation
                ? (string) ("\\" . $this->getNamespace($controllerLocation) . "\\" . $controllerName)
                : false;
        }

        //Run controller & fetch data
        if ($controllerClass = $this->controllers[$controllerName]) {
            $controller = new $controllerClass($data, $this->componentCache, $this->tagSanitizer);

            return $controller->getData();
        }

        return array();
    }

    /**
     * Creates a camelcased string from hypen based string
     *
     * @return string The expected controller name
     */
    public function camelCase($viewName): string
    {
        return (string) str_replace(
            ' ',
            '',
            ucwords(
                str_replace('-', ' ', $viewName),
            ),
        );
    }

    /**
     * Locates a controller
     *
     * @return string Controller path
     */
    public function locateController($controller)
    {
        if (is_array($this->controllerPaths) && !empty($this->controllerPaths)) {
            foreach ($this->controllerPaths as $path) {
                $file = $path . DIRECTORY_SEPARATOR . $controller . DIRECTORY_SEPARATOR . $controller . '.php';
                if (!$this->cachedFileExists($file)) {
                    continue;
                }
                return $file;
            }
        }

        return false;
    }

    /**
     * Get a class's namespace
     *
     * @param  string $classPath Path to the class php file
     *
     * @return string            Namespace or null
     */
    public function getNamespace($classPath)
    {
        $src = $this->cachedFileGetContents($classPath);
        if (preg_match('/namespace\s+(.+?);/', $src, $m)) {
            return $m[1];
        }
        return null;
    }

    /**
     * Remove .blade.php from view name
     *
     * @return string Simple view name without appended filetype
     */
    public function cleanViewName($viewName): string
    {
        return (string) str_replace('.blade.php', '', $viewName);
    }

    private function getConfigFilePath($path)
    {
        $phpConfigFile = $path . DIRECTORY_SEPARATOR . 'config.php';
        if ($this->cachedFileExists($phpConfigFile)) {
            return $phpConfigFile;
        }

        throw new \Exception('No PHP config file found in ' . $path);
    }

    private function readConfigFile(string $path)
    {
        if (basename($path) !== 'config.php' || !$this->isTrustedPhpConfigPath($path)) {
            throw new \UnexpectedValueException('Component configuration files must be trusted config.php files.');
        }

        return $this->normalizeComponentConfig(require $path);
    }

    /**
     * Normalize supported component configuration formats to the legacy array shape.
     *
     * @param mixed $config The loaded component configuration.
     * @return array
     */
    private function normalizeComponentConfig($config): array
    {
        if ($config instanceof ComponentConfig) {
            $reflector = $this->getDataReflector();

            return $this->assertValidComponentConfig([
                'slug' => $config->slug,
                'default' => $config->data ? $reflector->getDefaultArguments($config->data) : [],
                'types' => $config->data ? $reflector->getArgumentTypes($config->data) : [],
                'view' => $config->view,
                'dependency' => $config->dependencies,
                'data' => $config->data,
            ]);
        }

        if (!is_array($config)) {
            throw new \UnexpectedValueException(
                'Component configuration files must return a ComponentConfig instance or an array.',
            );
        }

        if (isset($config['data']) && is_object($config['data'])) {
            $config['data'] = get_class($config['data']);
        }

        return $this->assertValidComponentConfig($config);
    }

    /**
     * Validates the supported runtime configuration shape.
     *
     * @param array $config The normalized configuration array.
     * @return array
     */
    private function assertValidComponentConfig(array $config): array
    {
        if (!isset($config['slug']) || !is_string($config['slug']) || $config['slug'] === '') {
            throw new \UnexpectedValueException('Component configuration must define a non-empty string slug.');
        }

        if (isset($config['view']) && !is_string($config['view'])) {
            throw new \UnexpectedValueException('Component configuration view must be a string.');
        }

        if (
            isset($config['data'])
            && !is_string($config['data'])
            && !is_object($config['data'])
            && !is_null($config['data'])
        ) {
            throw new \UnexpectedValueException(
                'Component configuration data class must be a string, object instance, or null.',
            );
        }

        foreach (['default', 'types', 'dependency'] as $key) {
            if (isset($config[$key]) && !is_array($config[$key]) && !is_object($config[$key])) {
                throw new \UnexpectedValueException(
                    'Component configuration key "' . $key . '" must be an array or object.',
                );
            }
        }

        if (
            isset($config['description'])
            && !is_array($config['description'])
            && !is_object($config['description'])
            && !is_string($config['description'])
        ) {
            throw new \UnexpectedValueException(
                'Component configuration key "description" must be a string, array, or object.',
            );
        }

        return $config;
    }

    /**
     * Check if a file exists using cached results.
     *
     * This function checks for the existence of a file using cached results to improve performance.
     * It first looks in the cache for a previous check result and returns true if the file is found.
     * If not found in the cache, it checks the file system, updates the cache if found, and returns the result.
     *
     * @param string $path The path to the file to check.
     * @return bool Returns true if the file exists, false otherwise.
     */
    private function cachedFileExists($path)
    {
        $id = md5($path);

        // Check static cache first
        if (isset(self::$cache['fileExists'][$id])) {
            return true;
        }

        // Check file system
        if (file_exists($path)) {
            // Use atomic write to prevent race condition
            self::$cache['fileExists'][$id] = true;
            return true;
        }

        return false;
    }

    /**
     * Get file contents using cached results.
     *
     * This function retrieves file contents using cached results to improve performance.
     * It first looks in the cache for a previous result and returns it if found.
     * If not found in the cache, it reads the file, updates the cache, and returns the result.
     *
     * @param string $path The path to the file to read.
     * @return string|false Returns the file contents if successful, false otherwise.
     */
    private function cachedFileGetContents($path)
    {
        $id = md5($path);

        // Check static cache first
        if (isset(self::$cache['fileGetContents'][$id])) {
            return self::$cache['fileGetContents'][$id];
        }

        // Check WordPress cache if available
        if (function_exists('wp_cache_get')) {
            $cachedContent = wp_cache_get($id, 'fileGetContents');
            if ($cachedContent !== false) {
                // Cache the content in the static variable for future use.
                self::$cache['fileGetContents'][$id] = $cachedContent;
                return $cachedContent;
            }
        }

        // Read from file system
        $content = file_get_contents($path);

        // Return false if file_get_contents failed
        if ($content === false) {
            return false;
        }

        // Cache in WordPress cache if available
        if (function_exists('wp_cache_set')) {
            wp_cache_set($id, $content, 'fileGetContents');
        }

        // Cache the content in the static variable for future use.
        self::$cache['fileGetContents'][$id] = $content;

        return $content;
    }

    /**
     * Check if a file exists using cached results.
     *
     * This function checks for the existence of a file using cached results to improve performance.
     * It first looks in the cache for a previous check result and returns true if the file is found.
     * If not found in the cache, it checks the file system, updates the cache if found, and returns the result.
     *
     * @param string $path The path to the file to check.
     * @return bool Returns true if the file exists, false otherwise.
     */
    private function cachedGlob($path)
    {
        $id = md5($path);
        if (isset(self::$cache['glob'][$id])) {
            return self::$cache['glob'][$id];
        }

        if ($list = glob($path, GLOB_ONLYDIR)) {
            return self::$cache['glob'][$id] = $list;
        }

        return false;
    }

    /**
     * Recursively converts typed component input objects into arrays.
     *
     * @param mixed $value The value to normalize.
     * @return mixed
     */
    private function normalizeComponentInput($value, array $allowedDataClasses = [])
    {
        if ($value instanceof ComponentSlot) {
            return $value;
        }

        if ($value instanceof \Illuminate\Contracts\Support\Htmlable) {
            return $value;
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->normalizeComponentInput($item, $allowedDataClasses);
            }

            return $value;
        }

        if (is_object($value)) {
            if (!$value instanceof \stdClass && !$this->matchesAllowedDataClass($value, $allowedDataClasses)) {
                return $value;
            }

            $value = get_object_vars($value);

            foreach ($value as $key => $item) {
                $value[$key] = $this->normalizeComponentInput($item, $allowedDataClasses);
            }
        }

        return $value;
    }

    /**
     * Returns the typed data classes that may be normalized for a component.
     *
     * @param string|null $dataClass The root typed data class.
     * @return array<int, string>
     */
    private function getAllowedDataClasses(?string $dataClass): array
    {
        $cacheKey = $dataClass ?? '';

        $cachedAllowedClasses = self::$allowedDataClassesCache[$cacheKey] ?? null;
        if ($cachedAllowedClasses !== null) {
            return $cachedAllowedClasses;
        }

        $allowedClasses = [];
        $visitedClasses = [];

        $this->collectAllowedDataClasses($dataClass, $allowedClasses, $visitedClasses);

        return self::$allowedDataClassesCache[$cacheKey] = array_values(array_unique($allowedClasses));
    }

    /**
     * Recursively collects allowed typed data classes for normalization.
     *
     * @param string|null $dataClass The root typed data class.
     * @param array<int, string> $allowedClasses The accumulating allow-list.
     * @param array<string, bool> $visitedClasses The recursion guard.
     * @return void
     */
    private function collectAllowedDataClasses(?string $dataClass, array &$allowedClasses, array &$visitedClasses): void
    {
        if (!is_string($dataClass) || $dataClass === '' || !class_exists($dataClass)) {
            return;
        }

        if (isset($visitedClasses[$dataClass])) {
            return;
        }

        $visitedClasses[$dataClass] = true;
        $allowedClasses[] = $dataClass;

        $reflector = $this->getDataReflector();

        foreach ($reflector->getPropertyDefinitions($dataClass) as $definition) {
            foreach ($this->getNestedDataClassNames($definition, $dataClass) as $nestedClassName) {
                $this->collectAllowedDataClasses($nestedClassName, $allowedClasses, $visitedClasses);
            }
        }
    }

    /**
     * Resolves nested typed data classes from a reflected definition.
     *
     * @param array<string, mixed> $definition The reflected property definition.
     * @param string $contextDataClass The declaring data class.
     * @return array<int, string>
     */
    private function getNestedDataClassNames(array $definition, string $contextDataClass): array
    {
        $nestedClassNames = [];

        foreach (explode('|', $definition['type']) as $type) {
            $type = trim($type);

            if (substr($type, -2) === '[]') {
                $type = substr($type, 0, -2);
            }

            if ($this->isScalarType($type)) {
                continue;
            }

            $resolvedClass = $this->resolveDataClassName($type, $contextDataClass);
            if ($resolvedClass !== null) {
                $nestedClassNames[] = $resolvedClass;
            }
        }

        $collectionDataClass = $definition['collectionClass'] ?? $definition['collectionType'] ?? null;

        if (!empty($collectionDataClass)) {
            $resolvedCollectionClass = $this->resolveDataClassName(
                $collectionDataClass,
                $contextDataClass,
            );

            if ($resolvedCollectionClass !== null) {
                $nestedClassNames[] = $resolvedCollectionClass;
            }
        }

        return array_values(array_unique($nestedClassNames));
    }

    /**
     * Resolves a short or fully qualified data class name in context.
     *
     * @param string $dataClassName The class name to resolve.
     * @param string $contextDataClass The declaring data class.
     * @return string|null
     */
    private function resolveDataClassName(string $dataClassName, string $contextDataClass): ?string
    {
        if (class_exists($dataClassName)) {
            return $dataClassName;
        }

        $namespace = (new \ReflectionClass($contextDataClass))->getNamespaceName();
        $resolvedClassName = $namespace . '\\' . ltrim($dataClassName, '\\');

        return class_exists($resolvedClassName) ? $resolvedClassName : null;
    }

    /**
     * Determines whether an object should be treated as component data.
     *
     * @param object $value The object to inspect.
     * @param array<int, string> $allowedDataClasses The allowed classes.
     * @return bool
     */
    private function matchesAllowedDataClass(object $value, array $allowedDataClasses): bool
    {
        return in_array(get_class($value), $allowedDataClasses, true);
    }

    /**
     * Determines whether a reflected type is scalar/runtime-native.
     *
     * @param string $type The type string.
     * @return bool
     */
    private function isScalarType(string $type): bool
    {
        return in_array(
            $type,
            [
                'mixed',
                'NULL',
                'null',
                'boolean',
                'bool',
                'integer',
                'int',
                'double',
                'float',
                'string',
                'array',
                'object',
                'false',
                'true',
            ],
            true,
        );
    }

    /**
     * Determines whether a PHP config file is inside a trusted component path.
     *
     * @param string $path The config file path.
     * @return bool
     */
    private function isTrustedPhpConfigPath(string $path): bool
    {
        $resolvedPath = realpath($path);
        if ($resolvedPath === false) {
            return false;
        }

        foreach ($this->trustedComponentConfigPaths as $trustedPath) {
            $resolvedTrustedPath = realpath($trustedPath);
            if ($resolvedTrustedPath === false) {
                continue;
            }

            $trustedPrefix = rtrim($resolvedTrustedPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            if ($resolvedPath === $resolvedTrustedPath || str_starts_with($resolvedPath, $trustedPrefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns a cached reflector for typed component data contracts.
     *
     * @return ComponentDataReflector
     */
    private function getDataReflector(): ComponentDataReflector
    {
        if (!$this->dataReflector instanceof ComponentDataReflector) {
            $this->dataReflector = new ComponentDataReflector();
        }

        return $this->dataReflector;
    }

    /**
     * Determines whether a value matches any expected type.
     *
     * @param mixed $value The runtime value.
     * @param array $types The expected type strings.
     * @return bool
     */
    private function matchesAnyExpectedType($value, array $types): bool
    {
        foreach ($types as $type) {
            if ($this->matchesExpectedType($value, trim((string) $type))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determines whether a value matches a single expected type string.
     *
     * @param mixed $value The runtime value.
     * @param string $type The expected type string.
     * @return bool
     */
    private function matchesExpectedType($value, string $type): bool
    {
        $normalizedType = ltrim($type, '\\');

        return match ($normalizedType) {
            'mixed' => true,
            'NULL', 'null' => $value === null,
            'boolean', 'bool' => is_bool($value),
            'integer', 'int' => is_int($value),
            'double', 'float' => is_float($value),
            'string' => is_string($value),
            'array' => is_array($value),
            'object' => is_object($value),
            'false' => $value === false,
            'true' => $value === true,
            default => $this->matchesObjectType($value, $normalizedType),
        };
    }

    /**
     * Determines whether a value matches an object class type.
     *
     * @param mixed $value The runtime value.
     * @param string $type The expected class name.
     * @return bool
     */
    private function matchesObjectType($value, string $type): bool
    {
        if (!is_object($value)) {
            return strtolower(gettype($value)) === strtolower($type);
        }

        if ((class_exists($type) || interface_exists($type)) && $value instanceof $type) {
            return true;
        }

        return basename(str_replace('\\', '/', get_class($value))) === $type;
    }

    /**
     * Returns a readable runtime type name for error messages.
     *
     * @param mixed $value The runtime value.
     * @return string
     */
    private function getDisplayType($value): string
    {
        if (is_object($value)) {
            return basename(str_replace('\\', '/', get_class($value)));
        }

        return gettype($value);
    }
}
