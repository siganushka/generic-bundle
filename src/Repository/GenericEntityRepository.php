<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Repository;

use Doctrine\Common\Collections\Criteria;
use Doctrine\Common\Collections\Expr\Comparison;
use Doctrine\Common\Collections\Expr\Expression;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Siganushka\GenericBundle\Attribute\QueryFilter;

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
        $criteria = self::createCriteriaFromQueryDto($dto);

        $qb = $this->createQueryBuilderWithOrderBy($alias);
        $qb->addCriteria($criteria);

        return $qb;
    }

    /**
     * @deprecated since 1.4, use createCriteriaFromQueryDto() instead.
     */
    public static function createCriteriaFromDto(object $dto): Criteria
    {
        return self::createCriteriaFromQueryDto($dto);
    }

    public static function createCriteriaFromQueryDto(object $dto): Criteria
    {
        $expressions = [];
        foreach ((new \ReflectionClass($dto))->getProperties() as $property) {
            foreach (self::createPropertyExpressions($dto, $property) as $expression) {
                $expressions[] = $expression;
            }
        }

        return 0 === \count($expressions)
            ? Criteria::create()
            : Criteria::create()->andWhere(Criteria::expr()->andX(...$expressions));
    }

    /**
     * @return list<Expression>
     */
    private static function createPropertyExpressions(object $dto, \ReflectionProperty $property): array
    {
        if (!$property->isInitialized($dto)) {
            return [];
        }

        $filter = ($property->getAttributes(QueryFilter::class)[0] ?? null)?->newInstance() ?? null;
        if (null === $filter) {
            return [];
        }

        $value = $property->getValue($dto);

        // Normalize HTTP query boundary: convert empty strings ('') to null if forceOnNull is enabled.
        // In HTTP GET requests, empty parameters (e.g., '?parent=') are parsed as empty strings rather than null.
        // Without this normalization, 'shouldSkip' logic would treat '' as an invalid input and skip the field,
        // leading to unintended 'SELECT ALL' queries instead of triggering the expected 'IS NULL' condition.
        if ($filter->forceOnNull && '' === $value) {
            $value = null;
        }

        if (self::shouldSkip($value, $filter->forceOnNull)) {
            return [];
        }

        if ($filter->when && !\is_callable($filter->when)) {
            throw new \InvalidArgumentException('The QueryFilter::when is not a callable expression.');
        }

        if (\is_callable($filter->when) && !($filter->when)($dto, $value)) {
            return [];
        }

        $field = $filter->field ?? $property->getName();
        if (\is_string($filter->expr)) {
            return [self::createExpression($filter->expr, $field, $value)];
        }

        if (!\is_object($value)) {
            return [];
        }

        $expressions = [];
        foreach ($filter->expr as $subProperty => $subExpr) {
            if (!property_exists($value, $subProperty)) {
                continue;
            }

            $subValue = $value->$subProperty;
            if (!self::shouldSkip($subValue, $filter->forceOnNull)) {
                $expressions[] = self::createExpression($subExpr, $field, $subValue);
            }
        }

        return $expressions;
    }

    private static function createExpression(string $expr, string $field, mixed $value): Expression
    {
        return match ($expr) {
            Comparison::EQ => Criteria::expr()->eq($field, $value),
            Comparison::NEQ => Criteria::expr()->neq($field, $value),
            Comparison::LT => Criteria::expr()->lt($field, $value),
            Comparison::LTE => Criteria::expr()->lte($field, $value),
            Comparison::GT => Criteria::expr()->gt($field, $value),
            Comparison::GTE => Criteria::expr()->gte($field, $value),
            // IN/NIN accept both arrays and scalars, so '?foo=bar' and '?foo[]=bar' behave the same.
            Comparison::IN => Criteria::expr()->in($field, \is_array($value) ? $value : [$value]),
            Comparison::NIN => Criteria::expr()->notIn($field, \is_array($value) ? $value : [$value]),
            Comparison::CONTAINS => Criteria::expr()->contains($field, self::toStringValue($value)),
            Comparison::MEMBER_OF => Criteria::expr()->memberOf($field, $value),
            Comparison::STARTS_WITH => Criteria::expr()->startsWith($field, self::toStringValue($value)),
            Comparison::ENDS_WITH => Criteria::expr()->endsWith($field, self::toStringValue($value)),
            default => throw new \InvalidArgumentException(\sprintf('The QueryFilter::expr with value "%s" is not supported.', $expr)),
        };
    }

    private static function shouldSkip(mixed $value, bool $forceOnNull): bool
    {
        return (!$forceOnNull && null === $value) || '' === $value || [] === $value;
    }

    private static function toStringValue(mixed $value): string
    {
        return \is_string($value) ? $value : throw new \InvalidArgumentException('The QueryFilter value must be a string.');
    }
}
