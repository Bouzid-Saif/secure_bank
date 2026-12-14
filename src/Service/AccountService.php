<?php

namespace App\Service;

use App\Entity\Account;
use App\Entity\User;
use App\Repository\AccountRepository;
use Doctrine\ORM\EntityManagerInterface;

class AccountService
{
    public function __construct(
        private EntityManagerInterface $em,
        private AccountRepository $accountRepository,
    ) {}

    public function createAccount(User $user, string $type = 'CHECKING', string $currency = 'TND'): Account
    {
        $account = new Account();
        $account->setOwner($user);              // adapte: setUser() si ta propriété s'appelle "user"
        $account->setAccountNumber($this->generateAccountNumber());
        $account->setAccountType($type);
        $account->setBalance('1000.00');        // solde de départ simulé
        $account->setCurrency($currency);
        $account->setStatus('ACTIVE');
        $account->setCreatedAt(new \DateTimeImmutable());

        $this->em->persist($account);
        $this->em->flush();

        return $account;
    }

    private function generateAccountNumber(): string
    {
        do {
            $number = 'SB' . str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);
        } while ($this->accountRepository->findOneBy(['accountNumber' => $number]));

        return $number;
    }
}
