<?php

namespace App\Form;

use App\Entity\Poste;
use App\Entity\Visibilite;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class PosteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('libelle', TextType::class, [
                'label' => 'Libellé du poste',
                'required' => true,
            ])
            ->add('visibilites', EntityType::class, [
                'class' => Visibilite::class,
                'choice_label' => 'libelle',
                'multiple' => true,
                'expanded' => true,
                'mapped' => false,
                'required' => false,
                'label' => 'Afficher ce poste dans',
            ])
            ->add('logo', FileType::class, [
                'label' => 'Logo du poste (Format SVG)',
                'required' => false,
                'mapped' => false, 
                'constraints' => [
                    new File([
                        'maxSize' => '2M',
                    ])
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Poste::class,
        ]);
    }
}