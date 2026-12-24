<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Controller\Crud\Web;

use Knp\Component\Pager\PaginatorInterface;
use Siganushka\GenericBundle\Dto\PageQueryDto;
use Siganushka\GenericBundle\Repository\GenericEntityRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Twig\Environment;

trait IndexTrait
{
    use WebOperationsTrait;

    #[Route(methods: 'GET')]
    public function index(Request $request, DenormalizerInterface $denormalizer, Environment $twig, PageQueryDto $page, ?PaginatorInterface $paginator = null): Response
    {
        if (!$this->isGrantedForOperation(self::OPERATION_LIST, null)) {
            throw new AccessDeniedException();
        }

        $arguments = [];
        if ($this->queryDtoClass) {
            $arguments[] = $denormalizer->denormalize($request->query->all(), $this->queryDtoClass, 'csv');
        }

        $qb = $this->createEntityQueryBuilder(...$arguments);
        $er = $this->entityManager->getRepository($this->entityName);
        $query = $er instanceof GenericEntityRepository ? $er->prepareQuery($qb->getQuery()) : $qb->getQuery();

        $context = [];
        if ($this->paginationUsed) {
            if (null === $paginator) {
                throw new \LogicException('Pagination is enabled but the "Knp\Component\Pager\PaginatorInterface" service is not available. Install "knplabs/knp-paginator-bundle" or disable pagination with configureCrud(paginationUsed: false).');
            }

            $context['pagination'] = $paginator->paginate($query, $page->page, $page->size);
        } else {
            $context['items'] = $query->getResult();
        }

        $template = \sprintf('%s/%s.html.twig', $this->getTemplateAlias(), __FUNCTION__);
        $content = $twig->render($template, $context);

        return new Response($content);
    }
}
