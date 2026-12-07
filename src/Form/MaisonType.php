<?php

namespace App\Form;

use App\Entity\Maison;
use App\Entity\TypeCharpente;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MaisonType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('rue')
            ->add('copos', null, [
                'label' => 'Code postal',
            ])
            ->add('ville')
            ->add('typeCharpente', EntityType::class, [
                'class' => TypeCharpente::class,
                'choice_label' => 'nom',
                'placeholder' => 'Choisir un type de charpente',
            ])
            ->add('anneeConstruction', NumberType::class, [
                'label' => 'Année de construction',
                'html5' => false,
                'scale' => 0,
                'attr' => ['placeholder' => 'aaaa', 'inputmode' => 'numeric'],
                'invalid_message' => "L'année de construction doit être composée uniquement de chiffres.",
            ])
            ->add('superficieSectionCadastrale', NumberType::class, [
                'label' => 'Superficie de la section cadastrale (m²)',
                'required' => false,
                'html5' => false,
                'scale' => 0,
                'attr' => ['inputmode' => 'numeric'],
                'invalid_message' => 'La superficie doit être composée uniquement de chiffres.',
            ])
            ->add('maisonPhenix', CheckboxType::class, [
                'label' => 'Maison Phénix',
                'required' => false,
            ])
            ->add('distanceDepot', NumberType::class, [
                'label' => 'Distance au dépôt (km)',
                'html5' => false,
                'scale' => 0,
                'attr' => ['inputmode' => 'numeric'],
                'invalid_message' => 'La distance au dépôt doit être composée uniquement de chiffres.',
            ])
            ->add('tempsTrajet', NumberType::class, [
                'label' => 'Temps de trajet (min)',
                'required' => false,
                'html5' => false,
                'scale' => 0,
                'attr' => ['inputmode' => 'numeric'],
                'invalid_message' => 'Le temps de trajet doit être composé uniquement de chiffres.',
            ])
            ->add('surfaceHabitable', NumberType::class, [
                'label' => 'Surface habitable (m²)',
                'html5' => false,
                'scale' => 0,
                'attr' => ['inputmode' => 'numeric'],
                'invalid_message' => 'La surface habitable doit être composée uniquement de chiffres.',
            ])
            ->add('surfaceComblesCree', NumberType::class, [
                'label' => 'Surface des combles créée (m²)',
                'html5' => false,
                'scale' => 0,
                'attr' => ['inputmode' => 'numeric'],
                'invalid_message' => 'La surface des combles doit être composée uniquement de chiffres.',
            ])
            ->add('remarques', TextareaType::class, [
                'label' => 'Remarques',
            ])
            ->add('sectionCadastrale', null, [
                'label' => 'Section cadastrale',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Maison::class,
        ]);
    }
}