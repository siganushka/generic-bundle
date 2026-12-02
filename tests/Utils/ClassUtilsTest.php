<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Tests\Utils;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Siganushka\GenericBundle\Tests\Fixtures\ApiController;
use Siganushka\GenericBundle\Tests\Fixtures\Foo;
use Siganushka\GenericBundle\Utils\ClassUtils;

class ClassUtilsTest extends TestCase
{
    public function testGenerateAlias(): void
    {
        static::assertSame('class_utils_test', ClassUtils::generateAlias($this));
        static::assertSame('foo', ClassUtils::generateAlias(Foo::class));
        static::assertSame('api_controller', ClassUtils::generateAlias(ApiController::class));
    }

    #[DataProvider('realClassProvider')]
    public function testGetRealClass(string $class, string $expected): void
    {
        // @phpstan-ignore argument.type, argument.templateType (provider contains synthetic proxy class names)
        static::assertSame($expected, ClassUtils::getRealClass($class));
    }

    public function testGetRealClassWithObject(): void
    {
        static::assertSame(Foo::class, ClassUtils::getRealClass(new Foo()));
    }

    public static function realClassProvider(): iterable
    {
        yield 'plain class' => [Foo::class, Foo::class];
        yield 'doctrine proxy' => ['DoctrineProxies\\__CG__\\'.Foo::class, Foo::class];
        yield 'legacy proxy' => ['Proxies\\__CG__\\'.Foo::class, Foo::class];
        yield 'nested proxy marker' => ['DoctrineProxies\\__CG__\\Proxies\\__CG__\\'.Foo::class, Foo::class];
        yield 'marker inside class name' => ['App\\Foo__CG__Bar', 'App\\Foo__CG__Bar'];
    }
}
