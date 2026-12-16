<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Dto;

class PageQueryDto
{
    public function __construct(
        public readonly int $page = 1,
        public readonly ?int $size = null,
    ) {
    }
}
