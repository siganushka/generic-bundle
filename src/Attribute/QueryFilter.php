<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Attribute;

use Doctrine\Common\Collections\Expr\Comparison;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::IS_REPEATABLE)]
class QueryFilter
{
    /**
     * @param string|null              $field       Define entity field name
     * @param string|array             $expr        Define comparison expressions, IN/NIN accept scalars as single-element arrays
     * @param \Closure|array|null|null $when        Define whether the comparison expressions applies to the query
     * @param bool                     $forceOnNull define how to query NULL values
     */
    public function __construct(
        public readonly ?string $field = null,
        public readonly string|array $expr = Comparison::EQ,
        public readonly \Closure|array|null $when = null,
        public readonly bool $forceOnNull = false,
    ) {
    }
}
