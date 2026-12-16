<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Controller\ArgumentResolver;

use Siganushka\GenericBundle\Attribute\MapPageQuery;
use Siganushka\GenericBundle\Dto\PageQueryDto;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

class PageQueryValueResolver implements ValueResolverInterface
{
    public function __construct(
        private readonly string $pageName = MapPageQuery::DEFAULT_PAGE_NAME,
        private readonly string $sizeName = MapPageQuery::DEFAULT_SIZE_NAME,
        private readonly int $maxSize = MapPageQuery::DEFAULT_MAX_SIZE,
    ) {
    }

    /**
     * @return iterable<PageQueryDto>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        if (PageQueryDto::class !== $argument->getType()) {
            return [];
        }

        /** @var MapPageQuery|null */
        $attribute = $argument->getAttributes(MapPageQuery::class, ArgumentMetadata::IS_INSTANCEOF)[0] ?? null;

        $pageName = $attribute->pageName ?? $this->pageName;
        $sizeName = $attribute->sizeName ?? $this->sizeName;
        $maxSize = max(1, $attribute->maxSize ?? $this->maxSize);

        $page = $request->query->has($pageName) ? $request->query->getInt($pageName) : 1;
        $page = max(1, $page);

        $size = null;
        if ($request->query->has($sizeName)) {
            $size = $request->query->getInt($sizeName);
        } elseif (null !== $attribute?->defaultSize) {
            $size = $attribute->defaultSize;
        }

        if (null !== $size) {
            $size = min(max(1, $size), $maxSize);
        }

        return [new PageQueryDto($page, $size)];
    }
}
