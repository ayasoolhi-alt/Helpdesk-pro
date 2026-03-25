<?php

namespace App\Form;

use App\Entity\SystemSetting;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class SystemSettingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('companyName', TextType::class, [
                'label' => 'settings.company_name',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('supportEmail', EmailType::class, [
                'label' => 'settings.support_email',
                'attr' => ['class' => 'form-control'],
            ])
            ->add('maintenanceMode', \Symfony\Component\Form\Extension\Core\Type\CheckboxType::class, [
                'label' => 'Maintenance Mode',
                'required' => false,
                'attr' => ['class' => 'form-check-input'],
                'label_attr' => ['class' => 'form-check-label'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => SystemSetting::class,
        ]);
    }
}
