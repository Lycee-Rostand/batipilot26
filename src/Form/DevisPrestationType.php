<?php

namespace App\Form;

use App\Entity\DevisPrestation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class DevisPrestationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('quantite', NumberType::class, [
                'required' => false,
                'scale' => 2,
            ])
            ->add('montantHT', NumberType::class, [
                'required' => false,
                'scale' => 2,
            ])
            ->add('selectionne', CheckboxType::class, [
                'label' => false,
                'required' => false,
                'mapped' => false,
            ])
            ->addEventListener(FormEvents::POST_SET_DATA, static function (FormEvent $event): void {
                /** @var DevisPrestation|null $ligne */
                $ligne = $event->getData();
                $form = $event->getForm();

                if ($ligne instanceof DevisPrestation && $ligne->getId() !== null) {
                    $form->get('selectionne')->setData(true);
                }
            });
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => DevisPrestation::class,
        ]);
    }
}
