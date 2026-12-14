<?php

namespace App\Entity;

use App\Repository\AccountRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AccountRepository::class)]
class Account
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 34)]
    private ?string $accountNumber = null;

    #[ORM\Column(length: 30)]
    private ?string $accountType = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 15, scale: 3)]
    private ?string $balance = null;

    #[ORM\Column(length: 3)]
    private ?string $currency = null;

    #[ORM\Column(length: 20)]
    private ?string $status = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(inversedBy: 'accounts')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $owner = null;

    /**
     * @var Collection<int, Transaction>
     */
    #[ORM\OneToMany(targetEntity: Transaction::class, mappedBy: 'sourceAccount')]
    private Collection $sourceTransactions;

    /* #[ORM\OneToMany(targetEntity: Transaction::class, mappedBy: 'sourceAccount')]
    private Collection $destinationAccount;*/

    /*public function __construct()
    {
        $this->destinationAccount = new ArrayCollection();
    }*/
    public function __construct()
    {
        $this->sourceTransactions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAccountNumber(): ?string
    {
        return $this->accountNumber;
    }

    public function setAccountNumber(string $accountNumber): static
    {
        $this->accountNumber = $accountNumber;

        return $this;
    }

    public function getAccountType(): ?string
    {
        return $this->accountType;
    }

    public function setAccountType(string $accountType): static
    {
        $this->accountType = $accountType;

        return $this;
    }

    public function getBalance(): ?string
    {
        return $this->balance;
    }

    public function setBalance(string $balance): static
    {
        $this->balance = $balance;

        return $this;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): static
    {
        $this->currency = $currency;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    public function setOwner(?User $owner): static
    {
        $this->owner = $owner;

        return $this;
    }

    /**
     * @return Collection<int, Transaction>
     */
    /* public function getDestinationAccount(): Collection
    {
        return $this->destinationAccount;
    }

    public function addDestinationAccount(Transaction $destinationAccount): static
    {
        if (!$this->destinationAccount->contains($destinationAccount)) {
            $this->destinationAccount->add($destinationAccount);
            $destinationAccount->setSourceAccount($this);
        }

        return $this;
    }

    public function removeDestinationAccount(Transaction $destinationAccount): static
    {
        if ($this->destinationAccount->removeElement($destinationAccount)) {
            // set the owning side to null (unless already changed)
            if ($destinationAccount->getSourceAccount() === $this) {
                $destinationAccount->setSourceAccount(null);
            }
        }

        return $this;
    }*/
    public function getSourceTransactions(): Collection
    {
        return $this->sourceTransactions;
    }

    public function addSourceTransaction(Transaction $transaction): static
    {
        if (!$this->sourceTransactions->contains($transaction)) {
            $this->sourceTransactions->add($transaction);
            $transaction->setSourceAccount($this);
        }

        return $this;
    }

    public function removeSourceTransaction(Transaction $transaction): static
    {
        if ($this->sourceTransactions->removeElement($transaction)) {
            if ($transaction->getSourceAccount() === $this) {
                $transaction->setSourceAccount(null);
            }
        }

        return $this;
    }
}
