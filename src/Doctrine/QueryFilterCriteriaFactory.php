<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Doctrine;

use Doctrine\Common\Collections\Criteria;
use Doctrine\Common\Collections\Expr\Comparison;
use Doctrine\Common\Collections\Expr\Expression;
use Siganushka\GenericBundle\Attribute\QueryFilter;

class QueryFilterCriteriaFactory
{
    public static function create(object $dto): Criteria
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
