<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Controller\Crud;

use Knp\Component\Pager\PaginatorInterface;
use Siganushka\GenericBundle\Dto\PageQueryDto;
use Siganushka\GenericBundle\Repository\GenericEntityRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\SerializerInterface;

trait GetCollectionTrait
{
    use OperationsTrait;

    #[Route(methods: 'GET')]
    public function getCollection(Request $request, SerializerInterface $serializer, PageQueryDto $page, ?PaginatorInterface $paginator = null): JsonResponse
    {
        if (!$this->isGrantedForOperation(self::OPERATION_LIST, null)) {
            throw new AccessDeniedException();
        }

        $arguments = [];
        if ($this->queryDtoClass) {
            if (!$serializer instanceof DenormalizerInterface) {
                throw new \LogicException('The serializer must implement "DenormalizerInterface" to denormalize the query DTO.');
            }

            $arguments[] = $serializer->denormalize($request->query->all(), $this->queryDtoClass, 'csv');
        }

        $qb = $this->createEntityQueryBuilder(...$arguments);
        $er = $this->entityManager->getRepository($this->entityName);
        $query = $er instanceof GenericEntityRepository ? $er->prepareQuery($qb->getQuery()) : $qb->getQuery();

        if ($this->paginationUsed) {
            if (null === $paginator) {
                throw new \LogicException('Pagination is enabled but the "Knp\Component\Pager\PaginatorInterface" service is not available. Install "knplabs/knp-paginator-bundle" or disable pagination with configureCrud(paginationUsed: false).');
            }

            $data = $paginator->paginate($query, $page->page, $page->size);
        } else {
            $data = $query->getResult();
        }

        $json = $serializer->serialize($data, 'json', $this->serializationCollectionContext);

        return new JsonResponse($json, json: true);
    }
}
