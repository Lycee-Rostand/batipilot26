<?php

namespace App\Form;

use App\Entity\StatutChantier;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class StatutChantierType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', null, [
                'constraints' => [
                    new NotBlank(message: 'Veuillez saisir un nom.'),
                    new Length(max: 50, maxMessage: 'Le nom est trop long ({{ limit }} caractères maximum).'),
                ],
            ])
            ->add('archive')
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => StatutChantier::class,
            'constraints' => [
                new UniqueEntity(fields: ['nom'], message: 'Ce statut existe déjà.', errorPath: 'nom'),
            ],
        ]);
    }
}
