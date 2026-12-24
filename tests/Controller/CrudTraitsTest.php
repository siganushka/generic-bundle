<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Tests\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Knp\Component\Pager\Pagination\PaginationInterface;
use Knp\Component\Pager\PaginatorInterface;
use PHPUnit\Framework\TestCase;
use Siganushka\GenericBundle\Dto\PageQueryDto;
use Siganushka\GenericBundle\Event\AbstractEntityEvent;
use Siganushka\GenericBundle\Repository\GenericEntityRepository;
use Siganushka\GenericBundle\Tests\Fixtures\CrudController;
use Siganushka\GenericBundle\Tests\Fixtures\WebCrudController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Twig\Environment;

class CrudTraitsTest extends TestCase
{
    public function testCollectionUsesListOperation(): void
    {
        $controller = new CrudController();
        $controller->queryBuilder = $this->createQueryBuilder([]);
        $controller->entityManager = $this->createEntityManager('id', $this->createMock(EntityRepository::class));

        $serializer = $this->createMock(SerializerInterface::class);
        $serializer->method('serialize')->willReturn('[]');

        $response = $controller->getCollection(new Request(), $serializer, new PageQueryDto());

        static::assertSame('[]', $response->getContent());
        static::assertSame(['LIST'], $controller->operations);
    }

    public function testCollectionAppliesPrepareQuery(): void
    {
        $controller = new CrudController(paginationUsed: true);

        $query = $this->createMock(Query::class);
        $preparedQuery = $this->createMock(Query::class);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->method('getQuery')->willReturn($query);

        $repository = $this->createMock(GenericEntityRepository::class);
        $repository->expects(static::once())
            ->method('prepareQuery')
            ->with($query)
            ->willReturn($preparedQuery)
        ;

        $controller->queryBuilder = $queryBuilder;
        $controller->entityManager = $this->createEntityManager('id', $repository);

        $pagination = $this->createMock(PaginationInterface::class);
        $paginator = $this->createMock(PaginatorInterface::class);
        $paginator->expects(static::once())
            ->method('paginate')
            ->with($preparedQuery, 2, 20)
            ->willReturn($pagination)
        ;

        $serializer = $this->createMock(SerializerInterface::class);
        $serializer->method('serialize')->willReturn('[]');

        $controller->getCollection(new Request(), $serializer, new PageQueryDto(2, 20), $paginator);
    }

    public function testCollectionIsDenied(): void
    {
        $controller = new CrudController();
        $controller->granted = false;

        $this->expectException(AccessDeniedException::class);

        $controller->getCollection(new Request(), $this->createMock(SerializerInterface::class), new PageQueryDto());
    }

    public function testItemUsesReadOperation(): void
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('find')->willReturn(new \stdClass());

        $controller = new CrudController();
        $controller->entityManager = $this->createEntityManager('id', $repository);

        $serializer = $this->createMock(SerializerInterface::class);
        $serializer->method('serialize')->willReturn('{}');

        $response = $controller->getItem($serializer, '1');

        static::assertSame('{}', $response->getContent());
        static::assertSame(['READ'], $controller->operations);
    }

    public function testFindEntityUsesFindForPrimaryIdentifier(): void
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->expects(static::once())->method('find')->with('1')->willReturn(new \stdClass());
        $repository->expects(static::never())->method('findOneBy');

        $controller = new CrudController();
        $controller->entityManager = $this->createEntityManager('id', $repository);

        static::assertInstanceOf(\stdClass::class, $controller->find('1'));
    }

    public function testFindEntityUsesFindOneByForCustomIdentifier(): void
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->expects(static::once())->method('findOneBy')->with(['code' => '1'])->willReturn(new \stdClass());
        $repository->expects(static::never())->method('find');

        $controller = new CrudController(entityIdentifier: 'code');
        $controller->entityManager = $this->createEntityManager('id', $repository);

        static::assertInstanceOf(\stdClass::class, $controller->find('1'));
    }

    public function testPaginationWithoutPaginatorThrows(): void
    {
        $controller = new CrudController(paginationUsed: true);
        $controller->queryBuilder = $this->createQueryBuilder([]);
        $controller->entityManager = $this->createEntityManager('id', $this->createMock(EntityRepository::class));

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Pagination is enabled');

        $controller->getCollection(new Request(), $this->createMock(SerializerInterface::class), new PageQueryDto());
    }

    public function testPaginationPassesPageQueryDto(): void
    {
        $controller = new CrudController(paginationUsed: true);
        $controller->queryBuilder = $this->createQueryBuilder([]);
        $controller->entityManager = $this->createEntityManager('id', $this->createMock(EntityRepository::class));

        $pagination = $this->createMock(PaginationInterface::class);
        $paginator = $this->createMock(PaginatorInterface::class);
        $paginator->expects(static::once())
            ->method('paginate')
            ->with(static::isInstanceOf(Query::class), 2, 20)
            ->willReturn($pagination)
        ;

        $serializer = $this->createMock(SerializerInterface::class);
        $serializer->method('serialize')->with($pagination, 'json', ['groups' => 'std_class.collection'])->willReturn('{}');

        $response = $controller->getCollection(new Request(), $serializer, new PageQueryDto(2, 20), $paginator);

        static::assertSame('{}', $response->getContent());
    }

    public function testIndexAppliesPrepareQuery(): void
    {
        $controller = new WebCrudController(paginationUsed: true);

        $query = $this->createMock(Query::class);
        $preparedQuery = $this->createMock(Query::class);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->method('getQuery')->willReturn($query);

        $repository = $this->createMock(GenericEntityRepository::class);
        $repository->expects(static::once())
            ->method('prepareQuery')
            ->with($query)
            ->willReturn($preparedQuery)
        ;

        $controller->queryBuilder = $queryBuilder;
        $controller->entityManager = $this->createEntityManager('id', $repository);

        $pagination = $this->createMock(PaginationInterface::class);
        $paginator = $this->createMock(PaginatorInterface::class);
        $paginator->expects(static::once())
            ->method('paginate')
            ->with($preparedQuery, 3, 50)
            ->willReturn($pagination)
        ;

        $twig = $this->createMock(Environment::class);
        $twig->expects(static::once())
            ->method('render')
            ->with(static::stringContains('index.html.twig'), ['pagination' => $pagination])
            ->willReturn('html')
        ;

        $controller->index(new Request(), $this->createMock(DenormalizerInterface::class), $twig, new PageQueryDto(3, 50), $paginator);
    }

    public function testIndexPassesPageQueryDto(): void
    {
        $controller = new WebCrudController(paginationUsed: true);
        $controller->queryBuilder = $this->createQueryBuilder([]);
        $controller->entityManager = $this->createEntityManager('id', $this->createMock(EntityRepository::class));

        $pagination = $this->createMock(PaginationInterface::class);
        $paginator = $this->createMock(PaginatorInterface::class);
        $paginator->expects(static::once())
            ->method('paginate')
            ->with(static::isInstanceOf(Query::class), 3, 50)
            ->willReturn($pagination)
        ;

        $twig = $this->createMock(Environment::class);
        $twig->expects(static::once())
            ->method('render')
            ->with(static::stringContains('index.html.twig'), ['pagination' => $pagination])
            ->willReturn('html')
        ;

        $response = $controller->index(new Request(), $this->createMock(DenormalizerInterface::class), $twig, new PageQueryDto(3, 50), $paginator);

        static::assertSame('html', $response->getContent());
    }

    public function testQueryDtoRequiresDenormalizer(): void
    {
        $controller = new CrudController(queryDtoClass: \stdClass::class);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('DenormalizerInterface');

        $controller->getCollection(new Request(), $this->createMock(SerializerInterface::class), new PageQueryDto());
    }

    public function testCommitEntityPassesContext(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(static::once())->method('persist');
        $entityManager->expects(static::once())->method('flush');

        /** @var list<AbstractEntityEvent> $events */
        $events = [];

        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher->method('dispatch')->willReturnCallback(static function (object $event) use (&$events): object {
            if ($event instanceof AbstractEntityEvent) {
                $events[] = $event;
            }

            return $event;
        });

        $controller = new CrudController();
        $controller->entityManager = $entityManager;
        $controller->eventDispatcher = $eventDispatcher;

        $controller->commit('CREATE', new \stdClass(), ['foo' => 'bar']);

        static::assertCount(2, $events);
        static::assertSame(['foo' => 'bar'], $events[0]->getContext());
        static::assertSame(['foo' => 'bar'], $events[1]->getContext());
    }

    /**
     * @param list<mixed> $result
     */
    private function createQueryBuilder(array $result): QueryBuilder
    {
        $query = $this->createMock(Query::class);
        $query->method('getResult')->willReturn($result);

        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->method('getQuery')->willReturn($query);

        return $queryBuilder;
    }

    /**
     * @param EntityRepository<object> $repository
     */
    private function createEntityManager(string $identifier, EntityRepository $repository): EntityManagerInterface
    {
        $metadata = $this->createMock(ClassMetadata::class);
        $metadata->method('getSingleIdentifierFieldName')->willReturn($identifier);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getClassMetadata')->willReturn($metadata);
        $entityManager->method('getRepository')->willReturn($repository);

        return $entityManager;
    }
}
