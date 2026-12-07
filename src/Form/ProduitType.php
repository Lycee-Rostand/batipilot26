<?php

namespace App\Form;

use App\Entity\Poste;
use App\Entity\Produit;
use App\Repository\PosteRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProduitType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nomCourt')
            ->add('nomLong')
            ->add('montantHT')
            ->add('poste', EntityType::class, [
                'class' => Poste::class,
                'choice_label' => 'libelle',
                'label' => 'Poste',
                'placeholder' => '-- Choisir un poste --',
                'required' => false,
                'query_builder' => function (PosteRepository $repo) {
                    return $repo->createQueryBuilder('p')
                        ->orderBy('p.libelle', 'ASC');
                },
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Produit::class,
        ]);
    }
}