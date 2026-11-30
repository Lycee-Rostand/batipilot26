<?php

namespace App\Form;

use App\Entity\Poste;
use App\Entity\Prestataire;
use App\Repository\PosteRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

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
                'query_builder' => function (PosteRepository $repo) {
                    return $repo->createQueryBuilder('p')
                        ->orderBy('p.libelle', 'ASC');
                },
            ])
        ;

        if ($options['show_archive']) {
            $builder->add('archive', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => [
                    'Actif' => 0,
                    'Archivé' => 1,
                ],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Prestataire::class,
            'show_archive' => true,
        ]);
    }
}