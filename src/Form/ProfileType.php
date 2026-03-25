<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class ProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fullName', TextType::class, [
                'label' => 'settings.full_name',
                'required' => false,
            ])
            ->add('email', EmailType::class, [
                'label' => 'settings.email',
            ])
            ->add('avatar', FileType::class, [
                'label' => 'settings.avatar',
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File([
                        'maxSize' => '2048k',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                            'image/gif',
                        ],
                        'mimeTypesMessage' => 'Please upload a valid image (JPEG, PNG, GIF)',
                    ])
                ],
            ])
            ->add('theme', ChoiceType::class, [
                'label' => 'settings.theme',
                'choices' => [
                    'settings.theme_light' => 'light',
                    'settings.theme_dark' => 'dark',
                    'settings.theme_auto' => 'auto',
                ],
            ])
            ->add('language', ChoiceType::class, [
                'label' => 'settings.language',
                'mapped' => false,
                'choices' => [
                    '🇬🇧 English' => 'en',
                    '🇫🇷 Français' => 'fr',
                ],
                'data' => $options['current_locale'] ?? 'en',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'current_locale' => 'en',
        ]);
    }
}
