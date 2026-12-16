<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Tests\Controller\ArgumentResolver;

use Knp\Component\Pager\ArgumentAccess\RequestArgumentAccess;
use Knp\Component\Pager\Event\Subscriber\Paginate\ArraySubscriber;
use Knp\Component\Pager\Event\Subscriber\Paginate\PaginationSubscriber;
use Knp\Component\Pager\Paginator;
use PHPUnit\Framework\TestCase;
use Siganushka\GenericBundle\Attribute\MapPageQuery;
use Siganushka\GenericBundle\Controller\ArgumentResolver\PageQueryValueResolver;
use Siganushka\GenericBundle\Dto\PageQueryDto;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

class PageQueryValueResolverTest extends TestCase
{
    public function testUnsupportedTypeReturnsEmpty(): void
    {
        $resolver = new PageQueryValueResolver();
        $argument = new ArgumentMetadata('foo', \stdClass::class, false, false, null);

        static::assertSame([], iterator_to_array($resolver->resolve(new Request(), $argument)));
    }

    public function testDefaults(): void
    {
        $resolver = new PageQueryValueResolver();
        $dto = $this->resolve($resolver, Request::create('/'));

        static::assertSame(1, $dto->page);
        static::assertNull($dto->size);
    }

    public function testSize(): void
    {
        $resolver = new PageQueryValueResolver();
        $dto = $this->resolve($resolver, Request::create('/', parameters: ['page' => 2, 'size' => 20]));

        static::assertSame(2, $dto->page);
        static::assertSame(20, $dto->size);
    }

    public function testLegacyLimitIsIgnored(): void
    {
        $resolver = new PageQueryValueResolver();
        $dto = $this->resolve($resolver, Request::create('/', parameters: ['page' => 3, 'limit' => 30]));

        static::assertSame(3, $dto->page);
        static::assertNull($dto->size);
    }

    public function testBoundsClamping(): void
    {
        $resolver = new PageQueryValueResolver();

        $dto1 = $this->resolve($resolver, Request::create('/', parameters: ['page' => 0, 'size' => -5]));
        static::assertSame(1, $dto1->page);
        static::assertSame(1, $dto1->size);

        $dto2 = $this->resolve($resolver, Request::create('/', parameters: ['page' => -2, 'size' => 0]));
        static::assertSame(1, $dto2->page);
        static::assertSame(1, $dto2->size);

        $dto3 = $this->resolve($resolver, Request::create('/', parameters: ['page' => 2, 'size' => 250]));
        static::assertSame(2, $dto3->page);
        static::assertSame(MapPageQuery::DEFAULT_MAX_SIZE, $dto3->size);
    }

    public function testMapPageQueryAttributeOverrides(): void
    {
        $resolver = new PageQueryValueResolver(pageName: 'pg');

        // Uses resolver's configured pageName when attribute doesn't override it.
        $dto1 = $this->resolve($resolver, Request::create('/', parameters: ['pg' => 4]));
        static::assertSame(4, $dto1->page);
        static::assertNull($dto1->size);

        // Attribute overrides pageName, sizeName, defaultSize, maxSize.
        $attribute = new MapPageQuery(pageName: 'p', sizeName: 'per_page', defaultSize: 25, maxSize: 50);

        $dto2 = $this->resolve($resolver, Request::create('/', parameters: ['p' => 5]), [$attribute]);
        static::assertSame(5, $dto2->page);
        static::assertSame(25, $dto2->size);

        // Clamped by attribute maxSize.
        $dto3 = $this->resolve($resolver, Request::create('/', parameters: ['p' => 2, 'per_page' => 80]), [$attribute]);
        static::assertSame(2, $dto3->page);
        static::assertSame(50, $dto3->size);

        // defaultSize is also clamped by maxSize.
        $dto4 = $this->resolve($resolver, Request::create('/'), [new MapPageQuery(defaultSize: 80, maxSize: 30)]);
        static::assertSame(1, $dto4->page);
        static::assertSame(30, $dto4->size);
    }

    public function testWorksWithKnpPaginator(): void
    {
        $eventDispatcher = new EventDispatcher();
        $eventDispatcher->addSubscriber(new ArraySubscriber());
        $eventDispatcher->addSubscriber(new PaginationSubscriber());

        $requestStack = new RequestStack();
        $paginator = new Paginator($eventDispatcher, new RequestArgumentAccess($requestStack));
        $paginator->setDefaultPaginatorOptions([Paginator::DEFAULT_LIMIT => 15]);

        $resolver = new PageQueryValueResolver();

        $dto1 = $this->resolve($resolver, Request::create('/'));
        $pagination1 = $paginator->paginate([], $dto1->page, $dto1->size);
        static::assertSame(1, $pagination1->getCurrentPageNumber());
        static::assertSame(15, $pagination1->getItemNumberPerPage());

        $dto2 = $this->resolve($resolver, Request::create('/', parameters: ['page' => 2, 'size' => 25]));
        $pagination2 = $paginator->paginate([], $dto2->page, $dto2->size);
        static::assertSame(2, $pagination2->getCurrentPageNumber());
        static::assertSame(25, $pagination2->getItemNumberPerPage());
    }

    /**
     * @param list<object> $attributes
     */
    private function resolve(PageQueryValueResolver $resolver, Request $request, array $attributes = []): PageQueryDto
    {
        $argument = new ArgumentMetadata('pageQuery', PageQueryDto::class, false, false, null, attributes: $attributes);
        $resolved = iterator_to_array($resolver->resolve($request, $argument));

        static::assertCount(1, $resolved);
        static::assertInstanceOf(PageQueryDto::class, $resolved[0]);

        return $resolved[0];
    }
}
