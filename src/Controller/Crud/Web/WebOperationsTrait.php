<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Controller\Crud\Web;

use Siganushka\GenericBundle\Controller\Crud\OperationsTrait;
use Siganushka\GenericBundle\Utils\ClassUtils;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Translation\TranslatableMessage;

trait WebOperationsTrait
{
    use OperationsTrait;

    protected function addFlashMessage(Request $request, string $type, mixed $message): void
    {
        $session = $request->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add($type, $message);
        }
    }

    protected function addSuccessMessage(Request $request, string $message): void
    {
        $this->addFlashMessage($request, 'success', new TranslatableMessage($message));
    }

    protected function redirectToIndex(UrlGeneratorInterface $urlGenerator): RedirectResponse
    {
        $route = \sprintf('app_%s_index', $this->getControllerAlias());

        return new RedirectResponse($urlGenerator->generate($route, []), Response::HTTP_SEE_OTHER);
    }

    protected function getControllerAlias(): string
    {
        return str_replace(['_controller', '_'], '', ClassUtils::generateAlias($this));
    }

    protected function getTemplateAlias(): string
    {
        return str_replace('_controller', '', ClassUtils::generateAlias($this));
    }
}
