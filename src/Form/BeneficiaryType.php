<?php

namespace App\Form;

use App\Entity\Beneficiary;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class BeneficiaryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du bénéficiaire',
                'constraints' => [new NotBlank(), new Length(min: 2, max: 100)],
            ])
            ->add('accountNumber', TextType::class, [
                'label' => 'Numéro de compte',
                'constraints' => [
                    new NotBlank(),
                    new Regex(pattern: '/^[A-Z0-9]{8,30}$/', message: 'Format invalide (lettres majuscules et chiffres, 8 à 30 caractères).'),
                ],
            ])
            ->add('bankName', TextType::class, [
                'label' => 'Banque',
                'constraints' => [new NotBlank(), new Length(max: 100)],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Beneficiary::class]);
    }
}
