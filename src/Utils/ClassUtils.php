<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Utils;

class ClassUtils
{
    private const PROXY_MARKER = '\\__CG__\\';

    /**
     * @param object|class-string $objectOrClass
     */
    public static function generateAlias(object|string $objectOrClass): string
    {
        $parts = explode('\\', \is_object($objectOrClass) ? $objectOrClass::class : $objectOrClass);
        /** @var string */
        $class = preg_replace('/([a-z])([A-Z])/', '$1_$2', end($parts));

        return strtolower($class);
    }

    /**
     * Strips the Doctrine proxy marker from a class name, if present.
     *
     * @template T of object
     *
     * @param T|class-string<T> $objectOrClass
     *
     * @return class-string<T>
     */
    public static function getRealClass(object|string $objectOrClass): string
    {
        $class = \is_object($objectOrClass) ? $objectOrClass::class : $objectOrClass;

        if (false === $pos = strrpos($class, self::PROXY_MARKER)) {
            return $class;
        }

        /** @var class-string<T> */
        $class = substr($class, $pos + \strlen(self::PROXY_MARKER));

        return $class;
    }
}
