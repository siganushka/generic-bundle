<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Tests\Fixtures;

use Doctrine\ORM\QueryBuilder;
use Siganushka\GenericBundle\Controller\Crud\Web\IndexTrait;

class WebCrudController
{
    use IndexTrait;

    public ?QueryBuilder $queryBuilder = null;

    public function __construct(bool $paginationUsed = false)
    {
        $this->configureCrud(
            entityName: \stdClass::class,
            paginationUsed: $paginationUsed,
        );
    }

    protected function createEntityQueryBuilder(): QueryBuilder
    {
        return $this->queryBuilder ?? throw new \LogicException('The query builder is not configured.');
    }
}
