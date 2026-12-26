<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Repository;

use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Siganushka\GenericBundle\Doctrine\QueryFilterCriteriaFactory;

/**
 * @see https://github.com/bmewburn/vscode-intelephense/issues/2447
 *
 * @template T of object
 * @template-extends EntityRepository<T>
 */
class GenericEntityRepository extends EntityRepository
{
    /**
     * @param class-string<T> $entityClass
     */
    public function __construct(ManagerRegistry $registry, string $entityClass)
    {
        $manager = $registry->getManagerForClass($entityClass);
        if (!$manager instanceof EntityManagerInterface) {
            throw new \LogicException(\sprintf('Could not find the entity manager for class "%s". Check your Doctrine configuration to make sure it is configured to load this entity’s metadata.', $entityClass));
        }

        parent::__construct($manager, $manager->getClassMetadata($entityClass));
    }

    public function createQueryBuilderWithOrderBy(string $alias, ?string $indexBy = null, \SortDirection|string $orderBy = \SortDirection::Descending): QueryBuilder
    {
        // Compatible with doctrine/orm > 3.7.0
        if ($orderBy instanceof \SortDirection) {
            $orderBy = \SortDirection::Ascending === $orderBy ? 'ASC' : 'DESC';
        }

        $metadata = $this->getClassMetadata();
        $identifierFieldNames = $metadata->getIdentifierFieldNames();

        $qb = $this->createQueryBuilder($alias, $indexBy);
        foreach ($identifierFieldNames as $field) {
            $qb->addOrderBy($alias.'.'.$field, $orderBy);
        }

        return $qb;
    }

    /**
     * Override to customize the query before it is executed.
     */
    public function prepareQuery(Query $query): Query
    {
        return $query;
    }

    /**
     * @return T
     */
    public function createNew(mixed ...$args): object
    {
        return (new \ReflectionClass($this->getEntityName()))->newInstanceArgs($args);
    }

    /**
     * Creates a QueryBuilder with the default ordering and QueryFilter criteria from the query DTO.
     */
    public function createQueryBuilderWithQueryDto(string $alias, object $dto): QueryBuilder
    {
        $criteria = QueryFilterCriteriaFactory::create($dto);

        $qb = $this->createQueryBuilderWithOrderBy($alias);
        $qb->addCriteria($criteria);

        return $qb;
    }

    /**
     * @deprecated since 1.4, use QueryFilterCriteriaFactory::create() instead.
     */
    public static function createCriteriaFromDto(object $dto): Criteria
    {
        return QueryFilterCriteriaFactory::create($dto);
    }
}
