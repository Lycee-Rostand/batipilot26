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
                        'pattern' => '/^[\p{L}\s\'-]+$/u', // https://symfony.com/doc/current/reference/constraints/Regex.html 
                        'message' => 'Le nom ne peut contenir que des lettres, des espaces, des tirets ou des apostrophes.', 
                    ])
                ]
            ])

            ->add('prenom', TextType::class, [
                'constraints' => [
                    new Regex([
                        'pattern' => '/^[\p{L}\s\'-]+$/u',
                        'message' => 'Le nom ne peut contenir que des lettres, des espaces, des tirets ou des apostrophes.',
                    ])
                ]
            ])


            ->add('lieu_naissance', TextType::class, [
                'constraints' => [
                    new Regex([
                        'pattern' => '/^[\p{L}\s\'-]+$/u',
                        'message' => 'Le lieu de naissance ne peut contenir que des lettres, des espaces, des tirets ou des apostrophes.',
                    ])
                ]
            ])

            ->add('telephone1', TextType::class, [
                'constraints' => [
                    new Regex([
                        'pattern' => '/^[0-9]+$/', // https://www.regextutorial.org/regex-for-numbers-and-ranges.php
                        'message' => 'Le téléphonne ne peut comporter que des chiffres.',
                    ])
                ]
            ])

            ->add('mail1')
            ->add('dateNaissance1', DateType::class)

            ->add('civilite2', EntityType::class, [
                'class' => Civilite::class,
                'choice_label' => 'nom_long',
            ])

            ->add('nom2', TextType::class, [
                'constraints' => [
                    new Regex([
                        'pattern' => '/^[\p{L}\s\'-]+$/u', // https://symfony.com/doc/current/reference/constraints/Regex.html 
                        'message' => 'Le nom du 2 ème client ne peut contenir que des lettres, des espaces, des tirets ou des apostrophes.', 
                    ])
                ]
            ])

            ->add('prenom2', TextType::class, [
                'constraints' => [
                    new Regex([
                        'pattern' => '/^[\p{L}\s\'-]+$/u', // https://symfony.com/doc/current/reference/constraints/Regex.html 
                        'message' => 'Le prénom du 2 ème client ne peut contenir que des lettres, des espaces, des tirets ou des apostrophes.', 
                    ])
                ]
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Client::class,
        ]);
    }
}