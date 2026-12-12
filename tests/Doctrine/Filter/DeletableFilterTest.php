<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Tests\Doctrine\Filter;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use PHPUnit\Framework\TestCase;
use Siganushka\GenericBundle\Doctrine\Filter\DeletableFilter;

class DeletableFilterTest extends TestCase
{
    public function testAll(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);

        $reflClass = $this->createMock(\ReflectionClass::class);
        $reflClass->method('implementsInterface')
            ->willReturn(true)
        ;

        $foo = $this->createMock(ClassMetadata::class);
        $bar = $this->createMock(ClassMetadata::class);
        $bar->reflClass = $reflClass;
        $bar->method('hasField')->with('deleted')->willReturn(true);
        $bar->method('getColumnName')->with('deleted')->willReturn('deleted');

        $baz = $this->createMock(ClassMetadata::class);
        $baz->reflClass = $reflClass;
        $baz->method('hasField')->with('deleted')->willReturn(true);
        $baz->method('getColumnName')->with('deleted')->willReturn('deleted_id');

        $filter = new DeletableFilter($entityManager);
        static::assertSame('', $filter->addFilterConstraint($foo, 'foo'));
        static::assertSame('bar.deleted = 0', $filter->addFilterConstraint($bar, 'bar'));
        static::assertSame('baz.deleted_id = 0', $filter->addFilterConstraint($baz, 'baz'));
    }
}
