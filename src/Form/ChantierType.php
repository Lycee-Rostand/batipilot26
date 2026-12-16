<?php

namespace App\Form;

use App\Entity\Chantier;
use App\Entity\StatutChantier;
use App\Repository\StatutChantierRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ChantierType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $step = (int) ($options['step'] ?? 0);

        if ($step === 0 || $step === 1) {
            $builder
                ->add('reference', null, [
                    'required' => true,
                    'empty_data' => '',
                ])
                ->add('commentaire', null, [
                    'required' => false,
                    'empty_data' => null,
                ]);
        }

        if ($step === 0 || $step === 2) {
            $builder
                ->add('statut', EntityType::class, [
                    'class' => StatutChantier::class,
                    'choice_label' => 'nom',
                    'required' => true,
                    'query_builder' => static fn (StatutChantierRepository $repo) => $repo->createQueryBuilder('s')
                        ->where('s.archive = 0 OR s.archive IS NULL')
                        ->andWhere('LOWER(s.nom) NOT IN (:exclus)')
                        ->setParameter('exclus', ['archive', 'archives', 'en pause'])
                        ->orderBy('s.id', 'ASC'),
                ])
                ->add('dateDemarrage', null, [
                    'required' => true,
                    'widget' => 'single_text',
                ])
                ->add('dateFinPrevue', null, [
                    'required' => true,
                    'widget' => 'single_text',
                ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Chantier::class,
            'step' => 0,
        ]);

        $resolver->setAllowedTypes('step', 'int');
    }
}