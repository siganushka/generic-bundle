<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Controller\Crud;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Siganushka\GenericBundle\Event\EntityBeforeCreateEvent;
use Siganushka\GenericBundle\Event\EntityBeforeDeleteEvent;
use Siganushka\GenericBundle\Event\EntityBeforeUpdateEvent;
use Siganushka\GenericBundle\Event\EntityCreatedEvent;
use Siganushka\GenericBundle\Event\EntityDeletedEvent;
use Siganushka\GenericBundle\Event\EntityUpdatedEvent;
use Siganushka\GenericBundle\Repository\GenericEntityRepository;
use Siganushka\GenericBundle\Utils\ClassUtils;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Service\Attribute\Required;

trait OperationsTrait
{
    public const OPERATION_LIST = 'LIST';
    public const OPERATION_READ = 'READ';
    public const OPERATION_CREATE = 'CREATE';
    public const OPERATION_UPDATE = 'UPDATE';
    public const OPERATION_DELETE = 'DELETE';

    #[Required]
    public EntityManagerInterface $entityManager;

    #[Required]
    public EventDispatcherInterface $eventDispatcher;

    #[Required]
    public FormFactoryInterface $formFactory;

    /**
     * @var class-string<object>
     */
    protected string $entityName;

    protected string $entityIdentifier;

    /**
     * @var class-string<FormTypeInterface>|null
     */
    protected ?string $entityForm;

    protected ?string $queryDtoClass;
    protected array $serializationCollectionContext;
    protected array $serializationItemContext;
    protected bool $transactionUsed;
    protected bool $paginationUsed;

    /**
     * @param class-string<object>                 $entityName
     * @param class-string<FormTypeInterface>|null $entityForm
     * @param class-string<object>|null            $queryDtoClass
     * @param array<int, string>|string|null       $serializationCollectionGroups
     * @param array<int, string>|string|null       $serializationItemGroups
     * @param array<string, mixed>|null            $serializationCollectionContext
     * @param array<string, mixed>|null            $serializationItemContext
     */
    protected function configureCrud(
        string $entityName,
        ?string $entityIdentifier = null,
        ?string $entityForm = null,
        ?string $queryDtoClass = null,
        array|string|null $serializationCollectionGroups = null,
        array|string|null $serializationItemGroups = null,
        ?array $serializationCollectionContext = null,
        ?array $serializationItemContext = null,
        ?bool $transactionUsed = null,
        ?bool $paginationUsed = null,
    ): void {
        $entityAlias = ClassUtils::generateAlias($entityName);
        $serializationCollectionGroups ??= \sprintf('%s.collection', $entityAlias);
        $serializationItemGroups ??= \sprintf('%s.item', $entityAlias);

        $this->entityName = $entityName;
        $this->entityIdentifier = $entityIdentifier ?? 'id';
        $this->entityForm = $entityForm;
        $this->queryDtoClass = $queryDtoClass;
        $this->serializationCollectionContext = $serializationCollectionContext ?? [AbstractNormalizer::GROUPS => $serializationCollectionGroups];
        $this->serializationItemContext = $serializationItemContext ?? [AbstractNormalizer::GROUPS => $serializationItemGroups];
        $this->transactionUsed = $transactionUsed ?? false;
        $this->paginationUsed = $paginationUsed ?? true;
    }

    /**
     * Override to customize the collection query. When queryDtoClass is
     * configured, the denormalized DTO is passed as the first argument, so
     * the override signature must match the configured DTO class.
     */
    protected function createEntityQueryBuilder(): QueryBuilder
    {
        $er = $this->entityManager->getRepository($this->entityName);

        return $er instanceof GenericEntityRepository
            ? $er->createQueryBuilderWithOrderBy('entity')
            : $er->createQueryBuilder('entity');
    }

    protected function createEntity(mixed ...$args): object
    {
        $er = $this->entityManager->getRepository($this->entityName);

        return $er instanceof GenericEntityRepository
            ? $er->createNew(...$args)
            : (new \ReflectionClass($er->getClassName()))->newInstanceArgs($args);
    }

    protected function findEntity(int|string $id): object
    {
        $er = $this->entityManager->getRepository($this->entityName);
        $metadata = $this->entityManager->getClassMetadata($this->entityName);

        if ($this->entityIdentifier === $metadata->getSingleIdentifierFieldName()) {
            return $er->find($id) ?? throw new NotFoundHttpException('Not Found');
        }

        return $er->findOneBy([$this->entityIdentifier => $id])
            ?? throw new NotFoundHttpException('Not Found');
    }

    protected function createEntityForm(object $data, array $options = []): FormInterface
    {
        if (!$this->entityForm) {
            throw new \RuntimeException('The entity form class must be configured.');
        }

        return $this->formFactory->create($this->entityForm, $data, $options);
    }

    protected function commitEntity(string $operation, object $entity, array $context = []): void
    {
        [$callable, $preEvent, $postEvent] = match ($operation) {
            self::OPERATION_CREATE => [
                static fn (EntityManagerInterface $em) => $em->persist($entity),
                new EntityBeforeCreateEvent($entity, $context),
                new EntityCreatedEvent($entity, $context),
            ],
            self::OPERATION_UPDATE => [
                static fn () => null,
                new EntityBeforeUpdateEvent($entity, $context),
                new EntityUpdatedEvent($entity, $context),
            ],
            self::OPERATION_DELETE => [
                static fn (EntityManagerInterface $em) => $em->remove($entity),
                new EntityBeforeDeleteEvent($entity, $context),
                new EntityDeletedEvent($entity, $context),
            ],
            default => throw new BadRequestHttpException('Unexpected operation.'),
        };

        $this->eventDispatcher->dispatch($preEvent, $preEvent::getName($entity::class));
        $this->runInTransaction($callable);
        $this->eventDispatcher->dispatch($postEvent, $postEvent::getName($entity::class));
    }

    protected function runInTransaction(callable $func): void
    {
        if ($this->transactionUsed) {
            $this->entityManager->wrapInTransaction($func);
        } else {
            \call_user_func($func, $this->entityManager);
            $this->entityManager->flush();
        }
    }

    protected function isGrantedForOperation(string $operation, ?object $entity): bool
    {
        return \in_array($operation, [
            self::OPERATION_LIST,
            self::OPERATION_READ,
            self::OPERATION_CREATE,
            self::OPERATION_UPDATE,
            self::OPERATION_DELETE,
        ], true);
    }
}
