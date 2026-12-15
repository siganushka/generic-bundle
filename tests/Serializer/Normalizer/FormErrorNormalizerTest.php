<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Tests\Serializer\Normalizer;

use Siganushka\GenericBundle\Form\Type\DateRangeType;
use Siganushka\GenericBundle\Serializer\Normalizer\FormErrorNormalizer;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormErrorIterator;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Validator\Validation;

class FormErrorNormalizerTest extends TypeTestCase
{
    public function testNormalize(): void
    {
        $normalizer = new FormErrorNormalizer();

        $form = $this->createMock(FormInterface::class);
        $form->method('isSubmitted')->willReturn(true);
        $form->method('all')->willReturn([]);

        $formErrorIterator = new FormErrorIterator($form, [
            new FormError('foo'),
            new FormError('bar'),
            new FormError('baz'),
        ]);

        $form->method('getErrors')->willReturn($formErrorIterator);

        static::assertSame([
            'type' => 'https://symfony.com/errors/form',
            'title' => 'Unprocessable Content',
            'status' => 422,
            'detail' => 'foo',
            'errors' => [],
        ], $normalizer->normalize($form));

        static::assertSame([
            'type' => 'test type',
            'title' => 'Bad Request',
            'status' => 400,
            'detail' => 'foo',
        ], $normalizer->normalize($form, context: [
            FormErrorNormalizer::TYPE => 'test type',
            FormErrorNormalizer::STATUS => 400,
            FormErrorNormalizer::ERRORS => false,
        ]));

        $normalizer = new FormErrorNormalizer([
            FormErrorNormalizer::TYPE => 'test type aaa',
            FormErrorNormalizer::STATUS => 400,
        ]);

        static::assertSame([
            'type' => 'test type aaa',
            'title' => 'Bad Request',
            'status' => 400,
            'detail' => 'foo',
            'errors' => [],
        ], $normalizer->normalize($form));
    }

    public function testSupportsNormalization(): void
    {
        $normalizer = new FormErrorNormalizer();
        static::assertFalse($normalizer->supportsNormalization(new \stdClass()));

        $form = $this->createMock(FormInterface::class);
        $form->method('isSubmitted')->willReturn(false);
        $form->method('isValid')->willReturn(false);
        static::assertFalse($normalizer->supportsNormalization($form));

        $form = $this->createMock(FormInterface::class);
        $form->method('isSubmitted')->willReturn(true);
        $form->method('isValid')->willReturn(false);
        static::assertTrue($normalizer->supportsNormalization($form));
    }

    public function testGetSupportedTypes(): void
    {
        $normalizer = new FormErrorNormalizer();
        static::assertSame([
            FormInterface::class => false,
        ], $normalizer->getSupportedTypes(null));
    }

    public function testNormalizeNestedForm(): void
    {
        $normalizer = new FormErrorNormalizer();

        $form = $this->factory->createBuilder(FormType::class)
            ->add('username', TextType::class, ['label' => 'Username'])
            ->add(
                $this->factory->createNamedBuilder('profile', FormType::class, options: ['error_bubbling' => false])
                    ->add('bio', TextType::class)
                    ->add(
                        $this->factory->createNamedBuilder('address', FormType::class)
                            ->add('city', TextType::class)
                            ->add('street', TextType::class)
                    )
            )
            ->getForm()
        ;

        $form->submit([
            'username' => '',
            'profile' => [
                'bio' => 'hello',
                'address' => [
                    'city' => '',
                    'street' => 'Main St',
                ],
            ],
        ]);

        $form->get('username')->addError(new FormError('Username cannot be blank.'));
        $form->get('profile')->addError(new FormError('Invalid profile.'));
        $form->get('profile')->get('address')->get('city')->addError(new FormError('City is required.'));

        static::assertTrue($normalizer->supportsNormalization($form));

        $expected = [
            'type' => 'https://symfony.com/errors/form',
            'title' => 'Unprocessable Content',
            'status' => 422,
            'detail' => 'Username: Username cannot be blank.',
            'errors' => [
                'username' => ['error' => 'Username cannot be blank.'],
                'profile' => [
                    'error' => 'Invalid profile.',
                    'children' => [
                        'bio' => ['error' => null],
                        'address' => [
                            'error' => null,
                            'children' => [
                                'city' => ['error' => 'City is required.'],
                                'street' => ['error' => null],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        static::assertSame($expected, $normalizer->normalize($form));
    }

    public function testNormalizeCollectionForm(): void
    {
        $normalizer = new FormErrorNormalizer();

        $form = $this->factory->createBuilder(FormType::class)
            ->add('tags', CollectionType::class, [
                'entry_type' => TextType::class,
                'allow_add' => true,
            ])
            ->add('emptyTags', CollectionType::class, [
                'entry_type' => TextType::class,
                'allow_add' => true,
                'error_bubbling' => false,
            ])
            ->add('ranges', CollectionType::class, [
                'entry_type' => DateRangeType::class,
                'entry_options' => ['inherit_data' => false],
                'allow_add' => true,
            ])
            ->getForm()
        ;

        $form->submit([
            'tags' => ['php', ''],
            'emptyTags' => [],
            'ranges' => [
                ['startAt' => '2026-01-01', 'endAt' => '2026-01-10'],
                ['startAt' => '2026-02-10', 'endAt' => '2026-02-01'],
            ],
        ]);

        $form->get('tags')->get('1')->addError(new FormError('Tag cannot be blank.'));
        $form->get('emptyTags')->addError(new FormError('At least one tag is required.'));

        static::assertTrue($normalizer->supportsNormalization($form));

        $expected = [
            'type' => 'https://symfony.com/errors/form',
            'title' => 'Unprocessable Content',
            'status' => 422,
            'detail' => '1: Tag cannot be blank.',
            'errors' => [
                'tags' => [
                    'error' => null,
                    'children' => [
                        0 => ['error' => null],
                        1 => ['error' => 'Tag cannot be blank.'],
                    ],
                ],
                'emptyTags' => [
                    'error' => 'At least one tag is required.',
                ],
                'ranges' => [
                    'error' => null,
                    'children' => [
                        0 => [
                            'error' => null,
                            'children' => [
                                'startAt' => ['error' => null],
                                'endAt' => ['error' => null],
                            ],
                        ],
                        1 => [
                            'error' => null,
                            'children' => [
                                'startAt' => ['error' => null],
                                'endAt' => ['error' => 'This value should be greater than or equal to start date.'],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        static::assertSame($expected, $normalizer->normalize($form));
    }

    public function testNormalizeChoiceMultiple(): void
    {
        $normalizer = new FormErrorNormalizer();

        $form = $this->factory->createBuilder(FormType::class)
            ->add('roles', ChoiceType::class, [
                'label' => 'Roles',
                'choices' => [
                    'Admin' => 'ROLE_ADMIN',
                    'User' => 'ROLE_USER',
                ],
                'multiple' => true,
                'expanded' => false,
            ])
            ->add('permissions', ChoiceType::class, [
                'label' => 'Permissions',
                'choices' => [
                    'Read' => 'read',
                    'Write' => 'write',
                    'Delete' => 'delete',
                    'Export' => 'export',
                    'Import' => 'import',
                ],
                'multiple' => true,
                'expanded' => true,
            ])
            ->getForm()
        ;

        $form->submit([
            'roles' => [],
            'permissions' => ['read', 'invalid'],
        ]);

        $form->get('roles')->addError(new FormError('Please select at least one role.'));

        static::assertTrue($normalizer->supportsNormalization($form));

        $expected = [
            'type' => 'https://symfony.com/errors/form',
            'title' => 'Unprocessable Content',
            'status' => 422,
            'detail' => 'Roles: Please select at least one role.',
            'errors' => [
                'roles' => ['error' => 'Please select at least one role.'],
                'permissions' => ['error' => 'The selected choice is invalid.'],
            ],
        ];

        static::assertSame($expected, $normalizer->normalize($form));
    }

    protected function getExtensions(): array
    {
        return [
            new ValidatorExtension(Validation::createValidator()),
        ];
    }
}
