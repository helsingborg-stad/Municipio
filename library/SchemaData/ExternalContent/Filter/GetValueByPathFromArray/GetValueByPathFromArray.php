<?php

namespace Municipio\SchemaData\ExternalContent\Filter\GetValueByPathFromArray;

/**
 * Class GetValueByPathFromArray
 */
class GetValueByPathFromArray
{
    /**
     * Get value by path from array
     *
     * @param array $array
     * @param string $path
     * @return mixed
     */
    public function getValueByPath(array $array, $path): mixed
    {
        $path = explode('.', $path);

        return $this->getValueByPathRecursive($array, $path);
    }

    /**
     * Get value by path from array recursive
     *
     * @param mixed $array
     * @param array $path
     * @return mixed
     */
    private function getValueByPathRecursive(mixed $array, array $path): mixed
    {
        $key = array_shift($path);

        if (!is_array($array) || !array_key_exists($key, $array)) {
            return null;
        }

        if (empty($path)) {
            return $array[$key];
        }

        if (is_array($array[$key]) && array_is_list($array[$key])) {
            return array_map(function ($item) use ($path) {
                return $this->getValueByPathRecursive($item, $path);
            }, $array[$key]);
        }

        return $this->getValueByPathRecursive($array[$key], $path);
    }
}
