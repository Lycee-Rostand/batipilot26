<?php

namespace App\Form;

use App\Entity\Client;
use App\Entity\Civilite;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints\Regex;

class ClientType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('civilite1', EntityType::class, [
                'class' => Civilite::class,
                'choice_label' => 'nom_long',
            ])

            ->add('nom', TextType::class, [
                'constraints' => [
                    new Regex([
                        'pattern' => '/^[a-z]+$/i', // https://symfony.com/doc/current/reference/constraints/Regex.html 
                        'message' => 'Le nom ne peut contenir que des lettres.', 
                    ])
                ]
            ])

            ->add('prenom', TextType::class, [
                'constraints' => [
                    new Regex([
                        'pattern' => '/^[a-z]+$/i',
                        'message' => 'Le prenom ne peut contenir que des lettres.',
                    ])
                ]
            ])


            ->add('lieu_naissance')
            ->add('telephone1')
            ->add('mail1')
            ->add('dateNaissance1', DateType::class)

            ->add('civilite2', EntityType::class, [
                'class' => Civilite::class,
                'choice_label' => 'nom_long',
            ])

            ->add('nom2')
            ->add('prenom2')
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Client::class,
        ]);
    }
}