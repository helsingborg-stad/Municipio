<?php

declare(strict_types=1);

namespace ComponentLibrary\ComponentConfiguration;

use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;

/**
 * Reflects typed component data objects into runtime-friendly metadata.
 */
class ComponentDataReflector
{
    /**
     * @var array<string, array<string, string>>
     */
    private array $importCache = [];

    /**
     * Per-request cache of reflected property definitions keyed by data class.
     *
     * The definitions are derived solely from the constructor signature and
     * docblock of the class, which cannot change during a request.
     *
     * @var array<string, array<string, array<string, mixed>>>
     */
    private static array $definitionCache = [];

    /**
     * Returns the reflected contract keyed by constructor parameter name.
     *
     * @param string $dataClass The typed data object class name.
     * @return array<string, array<string, mixed>>
     */
    public function getPropertyDefinitions(string $dataClass): array
    {
        $cachedDefinitions = self::$definitionCache[$dataClass] ?? null;
        if ($cachedDefinitions !== null) {
            return $cachedDefinitions;
        }

        $definitions = $this->reflectPropertyDefinitions($dataClass);

        if (!$this->hasMutableDefault($definitions)) {
            self::$definitionCache[$dataClass] = $definitions;
        }

        return $definitions;
    }

    /**
     * Clears the per-class property definition cache.
     *
     * @return void
     */
    public static function clearCache(): void
    {
        self::$definitionCache = [];
    }

    /**
     * Reflects the property definitions for a data class without caching.
     *
     * @param string $dataClass The typed data object class name.
     * @return array<string, array<string, mixed>>
     */
    private function reflectPropertyDefinitions(string $dataClass): array
    {
        $reflectionClass = new ReflectionClass($dataClass);
        $constructor = $reflectionClass->getConstructor();

        if (!$constructor instanceof ReflectionMethod) {
            return [];
        }

        $collectionClasses = $this->getCollectionClasses($constructor);
        $collectionTypes = $this->getCollectionTypes($collectionClasses);
        $definitions = [];

        foreach ($constructor->getParameters() as $parameter) {
            $types = $this->getTypes($parameter);
            $name = $parameter->getName();
            $hasDefault = $parameter->isDefaultValueAvailable();

            $definitions[$name] = [
                'name' => $name,
                'type' => implode('|', $types),
                'types' => $types,
                'required' => !$parameter->isOptional(),
                'hasDefault' => $hasDefault,
                'default' => $hasDefault ? $parameter->getDefaultValue() : null,
                'collectionType' => $collectionTypes[$name] ?? null,
                'collectionClass' => $collectionClasses[$name] ?? null,
            ];
        }

        return $definitions;
    }

    /**
     * Returns legacy default arguments derived from typed constructor defaults.
     *
     * @param string $dataClass The typed data object class name.
     * @return array<string, mixed>
     */
    public function getDefaultArguments(string $dataClass): array
    {
        $defaults = [];

        foreach ($this->getPropertyDefinitions($dataClass) as $name => $definition) {
            if ($definition['hasDefault'] !== true) {
                continue;
            }

            $defaults[$name] = $definition['default'];
        }

        return $defaults;
    }

    /**
     * Returns legacy argument type strings derived from typed constructor params.
     *
     * @param string $dataClass The typed data object class name.
     * @return array<string, string>
     */
    public function getArgumentTypes(string $dataClass): array
    {
        $types = [];

        foreach ($this->getPropertyDefinitions($dataClass) as $name => $definition) {
            $types[$name] = $definition['type'];
        }

        return $types;
    }

    /**
     * Returns collection element short type names for resolved collection classes.
     *
     * @param array<string, string> $collectionClasses The resolved collection classes.
     * @return array<string, string>
     */
    private function getCollectionTypes(array $collectionClasses): array
    {
        return array_map(
            fn(string $value): string => $this->getShortClassName($value),
            $collectionClasses,
        );
    }

    /**
     * Determines whether any default value is a mutable object.
     *
     * Such defaults are produced fresh by reflection on every call, so caching
     * them would share one instance between callers. Enum cases are singletons
     * and therefore safe to cache.
     *
     * @param array<string, array<string, mixed>> $definitions The reflected definitions.
     * @return bool
     */
    private function hasMutableDefault(array $definitions): bool
    {
        foreach ($definitions as $definition) {
            if ($this->containsMutableObject($definition['default'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determines whether a value is, or contains, a non-enum object.
     *
     * @param mixed $value The value to inspect.
     * @return bool
     */
    private function containsMutableObject($value): bool
    {
        if (is_object($value)) {
            return !(interface_exists('UnitEnum', false) && is_a($value, 'UnitEnum'));
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                if ($this->containsMutableObject($item)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Returns collection element class names declared in the constructor docblock.
     *
     * @param ReflectionMethod $constructor The reflected constructor.
     * @return array<string, string>
     */
    private function getCollectionClasses(ReflectionMethod $constructor): array
    {
        $docComment = $constructor->getDocComment();

        if (!is_string($docComment) || $docComment === '') {
            return [];
        }

        $collectionTypes = [];

        foreach ($this->getParamTagMatches($docComment) as $match) {
            $declaredType = $this->normalizeCollectionDeclaration($match[0]);
            $parameterName = $match[1];

            if ($declaredType === null || substr($declaredType, -2) !== '[]') {
                continue;
            }

            $collectionType = substr($declaredType, 0, -2);
            $collectionTypes[$parameterName] = $this->resolveDocblockClassName(
                $collectionType,
                $constructor,
            );
        }

        return $collectionTypes;
    }

    /**
     * Returns normalized type names for a reflected constructor parameter.
     *
     * @param ReflectionParameter $parameter The reflected parameter.
     * @return array<int, string>
     */
    private function getTypes(ReflectionParameter $parameter): array
    {
        $type = $parameter->getType();

        if ($type instanceof ReflectionUnionType) {
            $types = [];

            foreach ($type->getTypes() as $namedType) {
                $types[] = $this->normalizeTypeName($namedType->getName());
            }

            $types = array_values(array_unique($types));

            usort(
                $types,
                static fn(string $left, string $right): int => match (true) {
                    $left === 'array' => 1,
                    $right === 'array' => -1,
                    default => 0,
                },
            );

            return $types;
        }

        if ($type instanceof ReflectionNamedType) {
            $types = [$this->normalizeTypeName($type->getName())];

            if ($type->allowsNull() && !in_array('NULL', $types, true)) {
                $types[] = 'NULL';
            }

            return $types;
        }

        return ['mixed'];
    }

    /**
     * Converts reflection type names to the legacy runtime type strings.
     *
     * @param string $typeName The reflected type name.
     * @return string
     */
    private function normalizeTypeName(string $typeName): string
    {
        return match ($typeName) {
            'bool' => 'boolean',
            'int' => 'integer',
            'float' => 'double',
            'null' => 'NULL',
            'false', 'true', 'array', 'string', 'object', 'mixed' => $typeName === 'null' ? 'NULL' : $typeName,
            default => ltrim($typeName, '\\'),
        };
    }

    /**
     * Returns the short class name for the provided fully qualified class name.
     *
     * @param string $className The fully qualified class name.
     * @return string
     */
    private function getShortClassName(string $className): string
    {
        return basename(str_replace('\\', '/', ltrim($className, '\\')));
    }

    /**
     * Resolves a docblock class name against imports and the declaring namespace.
     *
     * @param string $className The class name from PHPDoc.
     * @param ReflectionMethod $constructor The declaring constructor.
     * @return string
     */
    private function resolveDocblockClassName(string $className, ReflectionMethod $constructor): string
    {
        $className = ltrim($className, '\\');

        if (str_contains($className, '\\')) {
            return $className;
        }

        $declaringClass = $constructor->getDeclaringClass();
        $imports = $this->getImportedClasses($declaringClass->getFileName() ?: '');

        if (isset($imports[$className])) {
            return $imports[$className];
        }

        return $declaringClass->getNamespaceName() . '\\' . $className;
    }

    /**
     * Parses imported class aliases from a PHP source file.
     *
     * @param string $fileName The source file path.
     * @return array<string, string>
     */
    private function getImportedClasses(string $fileName): array
    {
        if ($fileName === '') {
            return [];
        }

        if (isset($this->importCache[$fileName])) {
            return $this->importCache[$fileName];
        }

        $contents = file_get_contents($fileName);
        if ($contents === false) {
            return $this->importCache[$fileName] = [];
        }

        $header = preg_split(
            '/^\s*(?:final\s+|abstract\s+)?(?:class|interface|trait|enum)\s+/m',
            $contents,
            2,
        )[0];

        preg_match_all('/^use\s+(?!function\s+|const\s+)([^;]+);/m', $header, $matches);

        $imports = [];

        foreach ($matches[1] as $importStatement) {
            foreach ($this->expandImportStatements(trim($importStatement)) as $expandedImportStatement) {
                $this->storeImportedClass($imports, $expandedImportStatement);
            }
        }

        return $this->importCache[$fileName] = $imports;
    }

    /**
     * Extracts complete @param declarations, including wrapped lines.
     *
     * @param string $docComment The raw docblock.
     * @return array<int, array{0:string,1:string}>
     */
    private function getParamTagMatches(string $docComment): array
    {
        $lines = preg_split('/\R/', $docComment) ?: [];
        $declarations = [];
        $currentDeclaration = null;

        foreach ($lines as $line) {
            if (preg_match('/^\s*\*\s*@param\s+(.+)$/', $line, $matches) === 1) {
                if ($currentDeclaration !== null) {
                    $declarations[] = $currentDeclaration;
                }

                $currentDeclaration = trim($matches[1]);
                continue;
            }

            if ($currentDeclaration === null) {
                continue;
            }

            if (preg_match('/^\s*\*\s*@\w+/', $line) === 1) {
                $declarations[] = $currentDeclaration;
                $currentDeclaration = null;
                continue;
            }

            if (preg_match('/^\s*\*\s*(.+)$/', $line, $matches) === 1) {
                $currentDeclaration .= ' ' . trim($matches[1]);
            }
        }

        if ($currentDeclaration !== null) {
            $declarations[] = $currentDeclaration;
        }

        $paramMatches = [];

        foreach ($declarations as $declaration) {
            if (preg_match('/^(.+?)\s+\$([A-Za-z_][A-Za-z0-9_]*)\b/', $declaration, $matches) === 1) {
                $paramMatches[] = [$matches[1], $matches[2]];
            }
        }

        return $paramMatches;
    }

    /**
     * Expands grouped use statements into individual imports.
     *
     * @param string $importStatement The raw import statement.
     * @return array<int, string>
     */
    private function expandImportStatements(string $importStatement): array
    {
        if (preg_match('/^(.+?)\\\\\{(.+)\}$/', $importStatement, $matches) !== 1) {
            return [$importStatement];
        }

        $prefix = rtrim($matches[1], '\\');
        $groupedImports = array_map('trim', explode(',', $matches[2]));

        return array_map(
            static fn(string $groupedImport): string => $prefix . '\\' . $groupedImport,
            $groupedImports,
        );
    }

    /**
     * Stores a single imported class alias.
     *
     * @param array<string, string> $imports The import map.
     * @param string $importStatement The import statement to store.
     * @return void
     */
    private function storeImportedClass(array &$imports, string $importStatement): void
    {
        $parts = preg_split('/\s+as\s+/i', trim($importStatement));
        $fullyQualifiedClassName = ltrim($parts[0], '\\');

        if ($fullyQualifiedClassName === '') {
            return;
        }

        $alias = $parts[1] ?? $this->getShortClassName($fullyQualifiedClassName);
        $imports[$alias] = $fullyQualifiedClassName;
    }

    /**
     * Normalizes a PHPDoc collection declaration to a concrete class[] shape.
     *
     * @param string $declaredType The raw PHPDoc type token.
     * @return string|null
     */
    private function normalizeCollectionDeclaration(string $declaredType): ?string
    {
        $declaredType = ltrim($declaredType, '?');

        if (preg_match('/^\((.+)\)$/', $declaredType, $matches) === 1) {
            $declaredType = $matches[1];
        }

        if (
            preg_match(
                '/^(?:array|list)<(?:[A-Za-z_\\\\][A-Za-z0-9_\\\\]*\s*,\s*)?([A-Za-z_\\\\][A-Za-z0-9_\\\\]*)>$/',
                $declaredType,
                $matches,
            ) === 1
        ) {
            return $matches[1] . '[]';
        }

        if (substr($declaredType, -2) !== '[]') {
            return null;
        }

        $collectionType = substr($declaredType, 0, -2);

        if (preg_match('/^[A-Za-z_\\\\][A-Za-z0-9_\\\\]*$/', $collectionType) !== 1) {
            return null;
        }

        return $collectionType . '[]';
    }
}
