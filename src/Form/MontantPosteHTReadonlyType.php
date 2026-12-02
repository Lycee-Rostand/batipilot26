<?php

namespace App\Form;

use App\Entity\MontantPosteDevis;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class MontantPosteHTReadonlyType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('montantCalculeHT', NumberType::class, [
            'label' => false,
            'scale' => 2,
            'attr' => [
                'readonly' => true,
                'class' => 'form-control-plaintext text-end fw-semibold',
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => MontantPosteDevis::class,
        ]);
    }
}
