<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\FormBuilderInterface;

final class DevisPosteType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('lignes', CollectionType::class, [
            'entry_type' => DevisPrestationType::class,
            'entry_options' => ['label' => false],
            'by_reference' => false,
            'label' => false,
        ]);
    }
}
