<?php

namespace App\Form;

use App\Entity\Employe;
use App\Entity\TypeCharpente;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;


class EmployeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom')
            ->add('prenom')
            ->add('coutHrHt')
            ->add('typeCharpente', EntityType::class, [
                'class' => TypeCharpente::class,
                'choice_label' => 'nom',
                'required' => false,
            ])
            ->add('photo', FileType::class, [
                'label' => false,
                'mapped' => false,
                'required' => false,
                'constraints' => [
                    new File(
                        maxSize: '5M',
                        mimeTypes: ['image/jpeg'],
                        mimeTypesMessage: 'Seules les images .jpg sont acceptées.',
                    ),
                    new Callback(function (mixed $file, ExecutionContextInterface $context): void {
                        if ($file instanceof UploadedFile && strtolower($file->getClientOriginalExtension()) !== 'jpg') {
                            $context->buildViolation('Seules les images .jpg sont acceptées.')->addViolation();
                        }
                    }),
                ],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Employe::class,
        ]);
    }
}
