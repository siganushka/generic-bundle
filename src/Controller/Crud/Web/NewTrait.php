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

trait NewTrait
{
    use WebOperationsTrait;

    #[Route('/new', methods: ['GET', 'POST'], priority: 10)]
    public function new(Request $request, Environment $twig, UrlGeneratorInterface $urlGenerator): Response
    {
        $entity = $this->createEntity();
        if (!$this->isGrantedForOperation(self::OPERATION_CREATE, $entity)) {
            throw new AccessDeniedException();
        }

        $form = $this->createEntityForm($entity);
        $form->add('submit', SubmitType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->commitEntity(self::OPERATION_CREATE, $entity);
            $this->addSuccessMessage($request, \sprintf('Entity %s created successfully!', $entity::class));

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
