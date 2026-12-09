<?php

namespace App\Form;

use App\Entity\Poste;
use App\Entity\Prestation;
use App\Entity\Tva;
use App\Entity\Unite;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class PrestationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('poste', EntityType::class, [
                'class' => Poste::class,
                'choice_label' => 'libelle',
                'query_builder' => fn (EntityRepository $r) => $r->createQueryBuilder('p')->orderBy('p.ordre', 'ASC'),
                'placeholder' => 'Choisir un poste',
                'label' => 'Poste',
            ])
            ->add('code', TextType::class, [
                'label' => 'Code',
                'empty_data' => '',
                'attr' => ['maxlength' => 30, 'placeholder' => 'ex. PL1'],
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'empty_data' => '',
                'attr' => ['rows' => 4],
            ])
            ->add('unite', EntityType::class, [
                'class' => Unite::class,
                'choice_label' => 'libelle',
                'required' => false,
                'placeholder' => '—',
                'label' => 'Unité',
            ])
            ->add('montantUnitaire', NumberType::class, [
                'label' => 'Montant HT (€)',
                'required' => false,
                'input' => 'string',
                'scale' => 2,
                'html5' => true,
                'attr' => ['min' => 0, 'step' => '0.01'],
            ])
            ->add('tva', EntityType::class, [
                'class' => Tva::class,
                'choice_label' => fn (Tva $tva) => $tva->getNom() . ' (' . str_replace('.', ',', (string) ($tva->getTaux() + 0)) . ' %)',
                'query_builder' => fn (EntityRepository $r) => $r->createQueryBuilder('t')
                    ->where('t.archive = 0')
                    ->orderBy('t.taux', 'DESC'),
                'placeholder' => 'Choisir un taux',
                'label' => 'TVA',
            ])
            ->add('dateDebutValidite', DateType::class, [
                'widget' => 'single_text',
                'label' => 'Début de validité du tarif',
            ])
            ->add('dateFinValidite', DateType::class, [
                'widget' => 'single_text',
                'required' => false,
                'label' => 'Fin de validité du tarif',
            ]);

        // la case "archivée" n'apparaît qu'en modification
        if ($options['avec_archive']) {
            $builder->add('archive', CheckboxType::class, [
                'required' => false,
                'label' => 'Archivée (n\'apparaît plus dans la liste ni dans les devis)',
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Prestation::class,
            'avec_archive' => false,
        ]);
        $resolver->setAllowedTypes('avec_archive', 'bool');
    }
}