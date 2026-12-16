<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Tests\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Siganushka\GenericBundle\Controller\ArgumentResolver\PageQueryValueResolver;
use Siganushka\GenericBundle\DependencyInjection\SiganushkaGenericExtension;
use Symfony\Component\DependencyInjection\Argument\TaggedIteratorArgument;
use Symfony\Component\DependencyInjection\Compiler\ResolveChildDefinitionsPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\EnvPlaceholderParameterBag;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpFoundation\RequestMatcher\PathRequestMatcher;

final class SiganushkaGenericExtensionTest extends TestCase
{
    public function testLoadDefaultConfig(): void
    {
        $container = $this->createContainerWithConfig();

        static::assertNull($container->getParameter('siganushka_generic.doctrine.table_prefix'));

        static::assertSame([
            'service_container',
            'siganushka_generic.json_response_listener',
            'siganushka_generic.knp_paginator_decorator',
            'siganushka_generic.page_query_value_resolver',
            'siganushka_generic.twig_extension',
            'siganushka_generic.twig_runtime',
            'siganushka_generic.security.mock_authenticator',
            'siganushka_generic.doctrine.nestable_listener',
            'siganushka_generic.doctrine.timestampable_listener',
            'siganushka_generic.doctrine.deletable_listener',
            'siganushka_generic.form.controller',
            'siganushka_generic.form.money_type_extension',
            'siganushka_generic.form.button_type_extension',
            'siganushka_generic.form.choice_type_extension',
            'siganushka_generic.form.collection_type_extension',
            'siganushka_generic.form.date_range_type',
            'siganushka_generic.serializer.serializer_dump_command',
        ], $container->getServiceIds());

        $jsonResponseListener = $container->getDefinition('siganushka_generic.json_response_listener');
        static::assertTrue($jsonResponseListener->hasTag('kernel.event_subscriber'));

        $knpPaginatorDecorator = $container->getDefinition('siganushka_generic.knp_paginator_decorator');
        static::assertSame(['knp_paginator', null, 0], $knpPaginatorDecorator->getDecoratedService());
        static::assertSame('%knp_paginator.page_name%', $knpPaginatorDecorator->getArgument('$pageName'));

        /** @var Reference */
        $decorated = $knpPaginatorDecorator->getArgument('$decorated');
        static::assertSame('siganushka_generic.knp_paginator_decorator.inner', $decorated->__toString());

        /** @var Reference */
        $requestStack = $knpPaginatorDecorator->getArgument('$requestStack');
        static::assertSame('request_stack', $requestStack->__toString());

        $pageQueryValueResolver = $container->getDefinition('siganushka_generic.page_query_value_resolver');
        static::assertSame([
            ['name' => PageQueryValueResolver::class],
        ], $pageQueryValueResolver->getTag('controller.argument_value_resolver'));

        $twigExtension = $container->getDefinition('siganushka_generic.twig_extension');
        static::assertTrue($twigExtension->hasTag('twig.extension'));

        $twigRuntime = $container->getDefinition('siganushka_generic.twig_runtime');
        static::assertTrue($twigRuntime->hasTag('twig.runtime'));

        $mockAuthenticator = $container->getDefinition('siganushka_generic.security.mock_authenticator');
        static::assertSame('%kernel.debug%', $mockAuthenticator->getArgument('$debug'));

        /** @var Reference */
        $httpUtils = $mockAuthenticator->getArgument('$httpUtils');
        static::assertSame('security.http_utils', $httpUtils->__toString());

        $nestableListener = $container->getDefinition('siganushka_generic.doctrine.nestable_listener');
        static::assertSame([
            ['event' => 'loadClassMetadata'],
        ], $nestableListener->getTag('doctrine.event_listener'));

        $timestampableListener = $container->getDefinition('siganushka_generic.doctrine.timestampable_listener');
        static::assertSame([
            ['event' => 'prePersist'],
            ['event' => 'preUpdate'],
        ], $timestampableListener->getTag('doctrine.event_listener'));

        $deletableListener = $container->getDefinition('siganushka_generic.doctrine.deletable_listener');
        static::assertSame([
            ['event' => 'onFlush', 'priority' => 128],
        ], $deletableListener->getTag('doctrine.event_listener'));

        $formController = $container->getDefinition('siganushka_generic.form.controller');
        static::assertTrue($formController->hasTag('controller.service_arguments'));

        $formTypes = $formController->getArgument('$formTypes');
        static::assertInstanceOf(TaggedIteratorArgument::class, $formTypes);
        static::assertSame('form.type', $formTypes->getTag());

        $serializerDumpCommand = $container->getDefinition('siganushka_generic.serializer.serializer_dump_command');
        static::assertTrue($serializerDumpCommand->hasTag('console.command'));

        /** @var Reference */
        $managerRegistry = $serializerDumpCommand->getArgument('$managerRegistry');
        static::assertSame('doctrine', $managerRegistry->__toString());

        /** @var Reference */
        $metadataFactory = $serializerDumpCommand->getArgument('$metadataFactory');
        static::assertSame('serializer.mapping.class_metadata_factory', $metadataFactory->__toString());

        static::assertSame('%kernel.project_dir%/config/serializer', $serializerDumpCommand->getArgument('$serializationDir'));
    }

    public function testWithConfigs(): void
    {
        $configs = [
            'doctrine' => [
                'table_prefix' => 'test_',
            ],
            'serializer' => [
                'form_error_normalizer' => true,
                'knp_pagination_normalizer' => true,
            ],
        ];

        $container = $this->createContainerWithConfig($configs, true);

        static::assertSame('test_', $container->getParameter('siganushka_generic.doctrine.table_prefix'));

        static::assertSame([
            'service_container',
            'siganushka_generic.json_response_listener',
            'siganushka_generic.knp_paginator_decorator',
            'siganushka_generic.page_query_value_resolver',
            'siganushka_generic.twig_extension',
            'siganushka_generic.twig_runtime',
            'siganushka_generic.security.mock_authenticator',
            'siganushka_generic.doctrine.table_prefix_listener',
            'siganushka_generic.doctrine.nestable_listener',
            'siganushka_generic.doctrine.timestampable_listener',
            'siganushka_generic.doctrine.deletable_listener',
            'siganushka_generic.form.controller',
            'siganushka_generic.form.csrf_type_extension',
            'siganushka_generic.form.money_type_extension',
            'siganushka_generic.form.button_type_extension',
            'siganushka_generic.form.choice_type_extension',
            'siganushka_generic.form.collection_type_extension',
            'siganushka_generic.form.date_range_type',
            'siganushka_generic.serializer.serializer_dump_command',
            'siganushka_generic.serializer.form_error_normalizer',
            'siganushka_generic.serializer.knp_pagination_normalizer',
        ], $container->getServiceIds());

        $tablePrefixListener = $container->getDefinition('siganushka_generic.doctrine.table_prefix_listener');
        static::assertSame([['event' => 'loadClassMetadata']], $tablePrefixListener->getTag('doctrine.event_listener'));
        static::assertSame('%siganushka_generic.doctrine.table_prefix%', $tablePrefixListener->getArgument('$prefix'));

        $csrfTypeExtension = $container->getDefinition('siganushka_generic.form.csrf_type_extension');
        static::assertTrue($csrfTypeExtension->hasTag('form.type_extension'));
        static::assertSame(-128, $csrfTypeExtension->getTag('form.type_extension')[0]['priority']);

        /** @var Reference */
        $requestStack = $csrfTypeExtension->getArgument('$requestStack');
        static::assertSame('request_stack', $requestStack->__toString());

        $formErrorNormalizer = $container->getDefinition('siganushka_generic.serializer.form_error_normalizer');
        static::assertTrue($formErrorNormalizer->hasTag('serializer.normalizer'));

        $knpPaginationNormalizer = $container->getDefinition('siganushka_generic.serializer.knp_pagination_normalizer');
        static::assertTrue($knpPaginationNormalizer->hasTag('serializer.normalizer'));
    }

    public function testRequestFormatListener(): void
    {
        $rules = [
            ['pattern' => '^/(api|shop)', 'format' => 'json'],
            ['pattern' => '^/server', 'format' => 'xml'],
        ];

        $container = $this->createContainerWithConfig(['request_format' => $rules]);

        $requestFormatListener = $container->getDefinition('siganushka_generic.request_format_listener');
        static::assertTrue($requestFormatListener->hasTag('kernel.event_subscriber'));

        $methodCalls = $requestFormatListener->getMethodCalls();
        static::assertCount(2, $methodCalls);
        static::assertSame('addMatcher', $methodCalls[0][0]);
        static::assertSame('json', $methodCalls[0][1][1]);
        static::assertSame('xml', $methodCalls[1][1][1]);

        /** @var Reference */
        $pathMatcher = $methodCalls[0][1][0];
        $pathMatcherDefinition = $container->getDefinition((string) $pathMatcher);
        static::assertSame(PathRequestMatcher::class, $pathMatcherDefinition->getClass());
        static::assertSame(['^/(api|shop)'], $pathMatcherDefinition->getArguments());
    }

    private function createContainerWithConfig(array $config = [], bool $csrf = false): ContainerBuilder
    {
        $parameters = [
            'form.type_extension.csrf.enabled' => $csrf,
        ];

        $extension = new SiganushkaGenericExtension();

        $container = new ContainerBuilder(new EnvPlaceholderParameterBag($parameters));
        $container->registerExtension($extension);
        $container->loadFromExtension($extension->getAlias(), $config);

        $container->getCompilerPassConfig()->setOptimizationPasses([new ResolveChildDefinitionsPass()]);
        $container->getCompilerPassConfig()->setRemovingPasses([]);
        $container->getCompilerPassConfig()->setAfterRemovingPasses([]);
        $container->compile();

        return $container;
    }
}
