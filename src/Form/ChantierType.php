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
        $builder
            ->add('reference')
            ->add('dateDemarrage')
            ->add('dateFinPrevue')
            ->add('commentaire', null, [
                'required' => false,
            ])
            ->add('statut', EntityType::class, [
                'class' => StatutChantier::class,
                'choice_label' => 'nom',
                'query_builder' => static fn (StatutChantierRepository $repo) => $repo->createQueryBuilder('s')
                    ->where('s.archive = 0 OR s.archive IS NULL')
                    ->andWhere('LOWER(s.nom) NOT IN (:exclus)')
                    ->setParameter('exclus', ['archive', 'archives', 'en pause'])
                    ->orderBy('s.id', 'ASC'),
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Chantier::class,
        ]);
    }
}