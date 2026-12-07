<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Tests\Fixtures;

use Doctrine\ORM\QueryBuilder;
use Siganushka\GenericBundle\Controller\Crud\GetCollectionTrait;
use Siganushka\GenericBundle\Controller\Crud\GetItemTrait;

class CrudController
{
    use GetCollectionTrait;
    use GetItemTrait;

    /**
     * @var list<string>
     */
    public array $operations = [];

    public bool $granted = true;

    public ?QueryBuilder $queryBuilder = null;

    /**
     * @param class-string<object>|null $queryDtoClass
     */
    public function __construct(
        bool $paginationUsed = false,
        ?string $queryDtoClass = null,
        ?string $entityIdentifier = null,
    ) {
        $this->configureCrud(
            entityName: \stdClass::class,
            entityIdentifier: $entityIdentifier,
            queryDtoClass: $queryDtoClass,
            paginationUsed: $paginationUsed,
        );
    }

    public function find(int|string $id): object
    {
        return $this->findEntity($id);
    }

    public function commit(string $operation, object $entity, array $context = []): void
    {
        $this->commitEntity($operation, $entity, $context);
    }

    protected function isGrantedForOperation(string $operation, ?object $entity = null): bool
    {
        $this->operations[] = $operation;

        return $this->granted;
    }

    protected function createEntityQueryBuilder(): QueryBuilder
    {
        return $this->queryBuilder ?? throw new \LogicException('The query builder is not configured.');
    }
}
