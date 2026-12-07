<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Controller\Crud\Web;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Translation\TranslatableMessage;

trait DeleteTrait
{
    use WebOperationsTrait;

    #[Route('/{id}/delete', methods: 'POST')]
    public function delete(Request $request, CsrfTokenManagerInterface $tokenManager, UrlGeneratorInterface $urlGenerator, string $id): RedirectResponse
    {
        $entity = $this->findEntity($id);
        if (!$this->isGrantedForOperation(self::OPERATION_DELETE, $entity)) {
            throw new AccessDeniedException();
        }

        $tokenId = \sprintf('delete_%s_%s', $this->getControllerAlias(), $id);
        $token = new CsrfToken($tokenId, $request->request->getString('_token'));
        if (!$tokenManager->isTokenValid($token)) {
            $this->addFlashMessage($request, 'danger', new TranslatableMessage('Invalid csrf token.'));

            return $this->redirectToIndex($urlGenerator);
        }

        $this->commitEntity(self::OPERATION_DELETE, $entity);
        $this->addSuccessMessage($request, \sprintf('Entity %s deleted successfully!', $entity::class));

        return $this->redirectToIndex($urlGenerator);
    }
}
