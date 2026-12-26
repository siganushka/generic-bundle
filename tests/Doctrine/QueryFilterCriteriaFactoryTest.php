<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Tests\Doctrine;

use Doctrine\Common\Collections\Expr\Expression;
use Doctrine\ORM\Query\QueryExpressionVisitor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Siganushka\GenericBundle\Doctrine\QueryFilterCriteriaFactory;
use Siganushka\GenericBundle\Dto\DateRangeDto;
use Siganushka\GenericBundle\Tests\Fixtures\QueryFilterDto;
use Siganushka\GenericBundle\Tests\Fixtures\QueryFilterDtoForceOnNull;
use Siganushka\GenericBundle\Tests\Fixtures\QueryFilterDtoInvalidExpr;
use Siganushka\GenericBundle\Tests\Fixtures\QueryFilterDtoInvalidWhen;

class QueryFilterCriteriaFactoryTest extends TestCase
{
    #[DataProvider('queryFilterProvider')]
    public function testCreate(object $dto, ?string $dql): void
    {
        $criteria = QueryFilterCriteriaFactory::create($dto);

        $whereExpression = $criteria->getWhereExpression();
        if (null === $dql) {
            static::assertNull($whereExpression);
        } else {
            static::assertInstanceOf(Expression::class, $whereExpression);

            $visitor = new QueryExpressionVisitor(['f']);

            $queryExpression = $visitor->dispatch($whereExpression);
            static::assertInstanceOf(\Stringable::class, $queryExpression);
            static::assertSame($dql, (string) $queryExpression);
        }
    }

    public function testCreateWithExprException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The QueryFilter::expr with value "INVALID" is not supported');

        $dto = new QueryFilterDtoInvalidExpr(q: 'hello');
        QueryFilterCriteriaFactory::create($dto);
    }

    public function testCreateWithWhenException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The QueryFilter::when is not a callable expression');

        $dto = new QueryFilterDtoInvalidWhen(q: 'hello');
        QueryFilterCriteriaFactory::create($dto);
    }

    public static function queryFilterProvider(): iterable
    {
        $now = new \DateTimeImmutable();

        yield [
            new QueryFilterDto(
                q1: 'q1_value',
                q2: 0,
                q3: false,
                q4: 'q4_value',
                q5: 'q5_value',
                q6: 'q6_value',
                q7: ['q7_value'],
                q8: ['q8_value'],
                q9: 'q9_value',
                q10: 'q10_value',
                q11: 'q11_value',
                q12: 'q12_value',
                q13: new DateRangeDto($now, $now->modify('+7 days')),
                q14: 'q14_value',
            ),
            'f.q1 = :q1 AND f.q2 <> :q2 AND f.q333 < :q333 AND f.q4 <= :q4 AND f.q5 > :q5 AND f.q6 >= :q6 AND f.q7 IN(:q7) AND f.q8 NOT IN(:q8) AND f.q9 LIKE :q9 AND q10 MEMBER OF q10_value AND f.q11 LIKE :q11 AND f.q12 LIKE :q12 AND f.q13 >= :q13 AND f.q13 <= :q13_12 AND f.q14 = :q14',
        ];

        yield [
            new QueryFilterDto(q1: null),
            null,
        ];

        yield [
            new QueryFilterDto(q1: ''),
            null,
        ];

        yield [
            new QueryFilterDto(q7: []),
            null,
        ];

        yield [
            new QueryFilterDto(q7: 'q7_value'),
            'f.q7 IN(:q7)',
        ];

        yield [
            new QueryFilterDto(q8: 'q8_value'),
            'f.q8 NOT IN(:q8)',
        ];

        yield [
            new QueryFilterDto(q13: new DateRangeDto()),
            null,
        ];

        yield [
            new QueryFilterDto(q13: new DateRangeDto(startAt: $now)),
            'f.q13 >= :q13',
        ];

        yield [
            new QueryFilterDto(q13: new DateRangeDto(endAt: $now)),
            'f.q13 <= :q13',
        ];

        yield [
            new QueryFilterDto(q14: 'q14_value'),
            null,
        ];

        yield [
            new QueryFilterDto(q1: 'q1_value', q14: 'q14_value'),
            'f.q1 = :q1 AND f.q14 = :q14',
        ];

        yield [
            new QueryFilterDtoForceOnNull(),
            'f.q IS NULL',
        ];

        yield [
            new QueryFilterDtoForceOnNull(q: 'q_value'),
            'f.q = :q',
        ];
    }
}
