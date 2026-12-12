<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Controller\Crud\Web;

use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Twig\Environment;

trait EditTrait
{
    use WebOperationsTrait;

    #[Route('/{id}/edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Environment $twig, UrlGeneratorInterface $urlGenerator, string $id): Response
    {
        $entity = $this->findEntity($id);
        if (!$this->isGrantedForOperation(self::OPERATION_UPDATE, $entity)) {
            throw new AccessDeniedException();
        }

        $form = $this->createEntityForm($entity);
        $form->add('submit', SubmitType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->commitEntity(self::OPERATION_UPDATE, $entity);
            $this->addSuccessMessage($request, \sprintf('Entity %s updated successfully!', $entity::class));

            return $this->redirectToIndex($urlGenerator);
        }

        $status = $form->isSubmitted() && !$form->isValid()
            ? Response::HTTP_UNPROCESSABLE_ENTITY
            : Response::HTTP_OK;

        $template = \sprintf('%s/form.html.twig', $this->getTemplateAlias());
        $content = $twig->render($template, ['form' => $form->createView()]);

        return new Response($content, $status);
    }
}
