<?php

namespace App\Service;

use App\Entity\Account;
use App\Entity\Transaction;
use App\Entity\User;
use App\Exception\BankingException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class TransactionService
{
    private const MAX_AMOUNT = '1000000.00';

    public function __construct(private EntityManagerInterface $em) {}

    public function deposit(User $user, Account $account, string $amount, ?string $description = null): Transaction
    {
        $amount = $this->normalizeAmount($amount);
        $this->assertOwner($account, $user);

        return $this->em->wrapInTransaction(function () use ($account, $amount, $description) {
            $this->lock($account);
            $this->assertActive($account);

            $account->setBalance(bcadd($account->getBalance(), $amount, 2));

            return $this->record('DEPOSIT', $amount, null, $account, $description);
        });
    }

    public function withdraw(User $user, Account $account, string $amount, ?string $description = null): Transaction
    {
        $amount = $this->normalizeAmount($amount);
        $this->assertOwner($account, $user);

        return $this->em->wrapInTransaction(function () use ($account, $amount, $description) {
            $this->lock($account);
            $this->assertActive($account);
            $this->assertSufficientFunds($account, $amount);

            $account->setBalance(bcsub($account->getBalance(), $amount, 2));

            return $this->record('WITHDRAWAL', $amount, $account, null, $description);
        });
    }

    public function transfer(User $user, Account $source, Account $destination, string $amount, ?string $description = null): Transaction
    {
        $amount = $this->normalizeAmount($amount);
        $this->assertOwner($source, $user);

        if ($source->getId() === $destination->getId()) {
            throw new BankingException('Le compte source et le compte destinataire doivent être différents.');
        }
        if ($source->getCurrency() !== $destination->getCurrency()) {
            throw new BankingException('Les virements entre devises différentes ne sont pas supportés.');
        }

        return $this->em->wrapInTransaction(function () use ($source, $destination, $amount, $description) {
            // Verrou toujours pris dans le même ordre (id croissant) : évite les deadlocks
            $accounts = [$source, $destination];
            usort($accounts, fn(Account $a, Account $b) => $a->getId() <=> $b->getId());
            foreach ($accounts as $account) {
                $this->lock($account);
            }

            $this->assertActive($source);
            $this->assertActive($destination);
            $this->assertSufficientFunds($source, $amount);

            $source->setBalance(bcsub($source->getBalance(), $amount, 2));
            $destination->setBalance(bcadd($destination->getBalance(), $amount, 2));

            return $this->record('TRANSFER', $amount, $source, $destination, $description);
        });
    }

    // ---------- Méthodes internes ----------

    /** Recharge le compte depuis la base avec un verrou d'écriture (SELECT ... FOR UPDATE). */
    private function lock(Account $account): void
    {
        $this->em->refresh($account, LockMode::PESSIMISTIC_WRITE);
    }

    private function normalizeAmount(string $amount): string
    {
        $amount = str_replace(',', '.', trim($amount));

        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amount)) {
            throw new BankingException('Montant invalide (maximum 2 décimales).');
        }

        $amount = bcadd($amount, '0', 2);

        if (bccomp($amount, '0.00', 2) <= 0) {
            throw new BankingException('Le montant doit être supérieur à 0.');
        }
        if (bccomp($amount, self::MAX_AMOUNT, 2) > 0) {
            throw new BankingException('Montant maximum par opération dépassé.');
        }

        return $amount;
    }

    private function assertOwner(Account $account, User $user): void
    {
        if ($account->getOwner() !== $user) {
            throw new BankingException('Opération non autorisée sur ce compte.');
        }
    }

    private function assertActive(Account $account): void
    {
        if ($account->getStatus() !== 'ACTIVE') {
            throw new BankingException('Le compte ' . $account->getAccountNumber() . ' n\'est pas actif.');
        }
    }

    private function assertSufficientFunds(Account $account, string $amount): void
    {
        if (bccomp($account->getBalance(), $amount, 2) < 0) {
            throw new BankingException('Solde insuffisant.');
        }
    }

    private function record(string $type, string $amount, ?Account $source, ?Account $destination, ?string $description): Transaction
    {
        $tx = new Transaction();
        $tx->setReference('TX-' . strtoupper(bin2hex(random_bytes(6))));
        $tx->setType($type);
        $tx->setAmount($amount);
        $tx->setStatus('COMPLETED');
        $tx->setDescription($description);
        $tx->setSourceAccount($source);
        $tx->setDestinationAccount($destination);
        $tx->setCreatedAt(new \DateTimeImmutable());

        $this->em->persist($tx);

        return $tx;
    }
}
