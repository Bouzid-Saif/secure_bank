<?php

namespace App\Form;

use App\Entity\Account;
use App\Entity\Beneficiary;
use App\Repository\AccountRepository;
use App\Repository\BeneficiaryRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Regex;

class TransferType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $user = $options['user'];

        $builder
            ->add('sourceAccount', EntityType::class, [
                'class' => Account::class,
                'label' => 'Compte à débiter',
                'choice_label' => fn(Account $a) => sprintf('%s — %s %s', $a->getAccountNumber(), $a->getBalance(), $a->getCurrency()),
                'query_builder' => fn(AccountRepository $r) => $r->createQueryBuilder('a')
                    ->where('a.owner = :user')
                    ->andWhere("a.status = 'ACTIVE'")
                    ->setParameter('user', $user),
                'constraints' => [new NotBlank()],
            ])
            ->add('beneficiary', EntityType::class, [
                'class' => Beneficiary::class,
                'label' => 'Bénéficiaire',
                'choice_label' => fn(Beneficiary $b) => sprintf('%s (%s)', $b->getName(), $b->getAccountNumber()),
                'query_builder' => fn(BeneficiaryRepository $r) => $r->createQueryBuilder('b')
                    ->where('b.owner = :user')
                    ->setParameter('user', $user),
                'constraints' => [new NotBlank()],
            ])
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

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('user');
    }
}
