<?php

namespace App\Form;

use App\Entity\Poste;
use App\Entity\Prestataire;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use App\Repository\PosteRepository;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

class PrestataireType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom')
            ->add('prenom')
            ->add('poste', EntityType::class, [
                'class' => Poste::class,
                'choice_label' => 'libelle',
                'label' => 'Poste',
                'placeholder' => '-- Choisir un poste --',
                'required' => false,
            ])
            ->add('archive', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Actif' => 0,
                    'Archivé' => 1,
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Prestataire::class,
        ]);
    }
}
