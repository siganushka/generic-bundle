<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Tests\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Siganushka\Contracts\Doctrine\SortableInterface;
use Siganushka\Contracts\Doctrine\SortableTrait;
use Siganushka\Contracts\Doctrine\TimestampableInterface;
use Siganushka\Contracts\Doctrine\TimestampableTrait;
use Siganushka\GenericBundle\Doctrine\QueryFilterCriteriaFactory;
use Siganushka\GenericBundle\Repository\GenericEntityRepository;
use Siganushka\GenericBundle\Tests\Fixtures\QueryFilterDto;

class GenericEntityRepositoryTest extends TestCase
{
    public function testAll(): void
    {
        $repository = $this->createRepository(Foo::class);

        $entity = $repository->createNew('foo');
        static::assertInstanceOf(Foo::class, $entity);
        static::assertSame('foo', $entity->getArg1());
        static::assertSame(128, $entity->getArg2());

        $entity = $repository->createNew('bar', 256);
        static::assertInstanceOf(Foo::class, $entity);
        static::assertSame('bar', $entity->getArg1());
        static::assertSame(256, $entity->getArg2());

        $entity->setArg1('baz');
        $entity->setArg2(512);
        static::assertSame('baz', $entity->getArg1());
        static::assertSame(512, $entity->getArg2());

        static::assertSame(
            'SELECT f FROM Siganushka\GenericBundle\Tests\Repository\Foo f ORDER BY f.id DESC',
            $repository->createQueryBuilderWithOrderBy('f')->getDQL()
        );

        static::assertSame(
            'SELECT f FROM Siganushka\GenericBundle\Tests\Repository\Foo f ORDER BY f.id ASC',
            $repository->createQueryBuilderWithOrderBy('f', orderBy: \SortDirection::Ascending)->getDQL()
        );
    }

    public function testCreateCriteriaFromDto(): void
    {
        $dto = new QueryFilterDto(q1: 'q1_value');

        static::assertEquals(
            QueryFilterCriteriaFactory::create($dto),
            GenericEntityRepository::createCriteriaFromDto($dto)
        );
    }

    public function testCreateQueryBuilderWithQueryDto(): void
    {
        $repository = $this->createRepository(Foo::class);
        $dto = new QueryFilterDto(q1: 'q1_value');

        static::assertSame(
            'SELECT f FROM Siganushka\GenericBundle\Tests\Repository\Foo f WHERE f.q1 = :q1 ORDER BY f.id DESC',
            $repository->createQueryBuilderWithQueryDto('f', $dto)->getDQL()
        );
    }

    public function testPrepareQueryReturnsSameQuery(): void
    {
        $query = $this->createMock(Query::class);
        $query->expects(static::never())->method('setFetchMode');

        $repository = $this->createRepository(Foo::class);

        static::assertSame($query, $repository->prepareQuery($query));
    }

    public function testCreateNewWithArgumentCountException(): void
    {
        $this->expectException(\ArgumentCountError::class);

        $repository = $this->createRepository(Foo::class);
        $repository->createNew();
    }

    /**
     * @param class-string<Foo> $entityClass
     *
     * @return GenericEntityRepository<Foo>
     */
    private function createRepository(string $entityClass): GenericEntityRepository
    {
        $classMetadata = new ClassMetadata($entityClass);
        $classMetadata->setIdentifier(['id']);

        $entityManager = $this->createMock(EntityManagerInterface::class);

        $entityManager->method('getClassMetadata')
            ->willReturn($classMetadata)
        ;

        $entityManager->method('createQueryBuilder')
            // Using willReturnCallback to create new instance
            ->willReturnCallback(static fn () => new QueryBuilder($entityManager))
        ;

        $managerRegistry = $this->createMock(ManagerRegistry::class);

        $managerRegistry->method('getManagerForClass')
            ->willReturn($entityManager)
        ;

        return new GenericEntityRepository($managerRegistry, $entityClass);
    }
}

class Foo implements SortableInterface, TimestampableInterface
{
    use SortableTrait;
    use TimestampableTrait;

    private ?string $arg1 = null;
    private ?int $arg2 = null;

    public function __construct(string $arg1, int $arg2 = 128)
    {
        $this->arg1 = $arg1;
        $this->arg2 = $arg2;
    }

    public function setArg1(string $arg1): self
    {
        $this->arg1 = $arg1;

        return $this;
    }

    public function getArg1(): ?string
    {
        return $this->arg1;
    }

    public function setArg2(int $arg2): self
    {
        $this->arg2 = $arg2;

        return $this;
    }

    public function getArg2(): ?int
    {
        return $this->arg2;
    }
}
