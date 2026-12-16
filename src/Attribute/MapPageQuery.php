<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Attribute;

use Siganushka\GenericBundle\Controller\ArgumentResolver\PageQueryValueResolver;
use Symfony\Component\HttpKernel\Attribute\ValueResolver;

#[\Attribute(\Attribute::TARGET_PARAMETER)]
class MapPageQuery extends ValueResolver
{
    public const DEFAULT_PAGE_NAME = 'page';
    public const DEFAULT_SIZE_NAME = 'size';
    public const DEFAULT_MAX_SIZE = 100;

    public function __construct(
        public readonly ?string $pageName = null,
        public readonly ?string $sizeName = null,
        public readonly ?int $defaultSize = null,
        public readonly ?int $maxSize = null,
        string $resolver = PageQueryValueResolver::class,
        bool $disabled = false,
    ) {
        parent::__construct($resolver, $disabled);
    }
}
