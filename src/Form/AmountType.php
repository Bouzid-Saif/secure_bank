<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class AmountType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('amount', TextType::class, [
                'label' => 'Montant',
                'attr' => ['inputmode' => 'decimal', 'placeholder' => '0.00'],
                'constraints' => [
                    new NotBlank(),
                    new Regex(pattern: '/^\d{1,10}([.,]\d{1,2})?$/', message: 'Montant invalide.'),
                ],
            ])
            ->add('description', TextType::class, [
                'label' => 'Motif (optionnel)',
                'required' => false,
                'constraints' => [new Length(max: 255)],
            ]);
    }
}
