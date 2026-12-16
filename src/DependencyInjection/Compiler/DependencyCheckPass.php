<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class DependencyCheckPass implements CompilerPassInterface
{
    public const DEPENDENCY_MAPPING = [
        'siganushka_generic.serializer.serializer_dump_command' => 'doctrine',
        'siganushka_generic.twig_extension' => 'twig',
        'siganushka_generic.twig_runtime' => 'twig',
        'siganushka_generic.knp_paginator_decorator' => 'knp_paginator',
    ];

    public function process(ContainerBuilder $container): void
    {
        foreach (self::DEPENDENCY_MAPPING as $serviceId => $dependencyId) {
            if (!$container->has($dependencyId)) {
                $container->removeDefinition($serviceId);
            }
        }

        if ($container->hasDefinition('siganushka_generic.page_query_value_resolver') && $container->hasParameter('knp_paginator.page_name')) {
            $container->getDefinition('siganushka_generic.page_query_value_resolver')
                ->setArgument('$pageName', $container->getParameter('knp_paginator.page_name'))
            ;
        }
    }
}
